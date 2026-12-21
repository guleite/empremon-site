<?php
/**
 * Envio por SMTP autenticado (STARTTLS + AUTH LOGIN), sem bibliotecas externas.
 * Usado quando config.local.php traz os dados do servidor SMTP.
 * Retorna '' quando deu certo, ou a descricao do erro.
 */
declare(strict_types=1);

function smtp_enviar(array $smtp, string $de, array $para, string $cabecalhos, string $mensagem): string
{
    $sock = @stream_socket_client('tcp://' . $smtp['host'] . ':' . (int)$smtp['porta'], $errno, $errstr, 20);
    if (!$sock) {
        return "conexao: $errstr ($errno)";
    }
    stream_set_timeout($sock, 30);

    $ler = function () use ($sock): string {
        $resp = '';
        while (($linha = fgets($sock, 1024)) !== false) {
            $resp .= $linha;
            if (strlen($linha) < 4 || $linha[3] === ' ') {
                break;
            }
        }
        return $resp;
    };
    $cmd = function (string $linha, array $esperado) use ($sock, $ler): string {
        if ($linha !== '') {
            fwrite($sock, $linha . "\r\n");
        }
        $resp = $ler();
        $codigo = (int)substr($resp, 0, 3);
        if (!in_array($codigo, $esperado, true)) {
            throw new RuntimeException(trim(preg_replace('/\s+/', ' ', $resp)) ?: 'sem resposta do servidor');
        }
        return $resp;
    };

    try {
        $cmd('', [220]);
        $local = gethostname() ?: 'localhost';
        $cmd('EHLO ' . $local, [250]);
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0))) {
            throw new RuntimeException('falha ao iniciar TLS');
        }
        $cmd('EHLO ' . $local, [250]);
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($smtp['usuario']), [334]);
        $cmd(base64_encode($smtp['senha']), [235]);
        $cmd('MAIL FROM:<' . $de . '>', [250]);
        foreach ($para as $p) {
            $cmd('RCPT TO:<' . $p . '>', [250, 251]);
        }
        $cmd('DATA', [354]);
        $dados = $cabecalhos . "\r\n\r\n" . $mensagem;
        $dados = preg_replace("/\r?\n/", "\r\n", $dados);
        $dados = preg_replace('/^\./m', '..', $dados); // dot-stuffing
        $cmd($dados . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($sock);
        return '';
    } catch (RuntimeException $e) {
        @fwrite($sock, "QUIT\r\n");
        fclose($sock);
        return $e->getMessage();
    }
}
