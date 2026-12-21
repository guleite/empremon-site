<?php
/**
 * Recebe os quatro formularios do site (Contato, Trabalhe conosco, Locacao e Vistoria),
 * valida, guarda uma copia e envia por e-mail.
 */
declare(strict_types=1);
mb_internal_encoding('UTF-8');
date_default_timezone_set('America/Sao_Paulo');

$config = require __DIR__ . '/config.php';
// Dados do servidor SMTP (usuario e senha) ficam so no servidor, fora do GitHub.
// Primeiro procura fora da pasta publica (pasta do dominio na Hostinger), depois em formularios/.
foreach ([dirname(__DIR__, 2) . '/empremon-formularios.php', __DIR__ . '/config.local.php'] as $arquivoLocal) {
    if (is_readable($arquivoLocal)) {
        $config = array_replace($config, (array)require $arquivoLocal);
        break;
    }
}
require __DIR__ . '/smtp.php';

$equipamentos = [
    '5' => 'Carreta Extensiva', '11' => 'Carreta Prancha 3 Eixos Rebaixada', '9' => 'MD 300 C', '13' => 'MD 45007',
    '4' => 'PKK 23000 A', '10' => 'JCB 540-170', '16' => 'MD 43607', '17' => 'Luna 32507',
    '18' => 'Carreta Prancha 4 Eixos Reta', '19' => 'Luna 36500', '1' => 'STC 1000', '21' => 'SAC 1300S',
    '6' => 'Manitou MT-X1740SLT', '7' => 'SAC 2500 S', '8' => 'TMS 760 E GROVE', '23' => 'PK 42502',
    '2' => 'STC 75', '20' => 'STC 900T5', '3' => 'STC 400T5',
];

$formularios = [
    'entre-em-contato' => [
        'titulo' => 'Fale conosco', 'chave' => 'contact', 'id' => 'new_contact',
        'campos' => ['name' => 'Nome', 'email' => 'E-mail', 'phone' => 'Telefone', 'message' => 'Mensagem'],
        'obrigatorios' => ['name', 'email'],
    ],
    'trabalhe-conosco' => [
        'titulo' => 'Trabalhe conosco', 'chave' => 'job_request', 'id' => 'new_job_request',
        'campos' => ['name' => 'Nome', 'email' => 'E-mail', 'phone' => 'Telefone', 'occupation_area' => 'Área de interesse', 'question' => 'Por que gostaria de trabalhar conosco?'],
        'obrigatorios' => ['name', 'email'], 'anexo' => 'file',
    ],
    'formulario-de-locacao' => [
        'titulo' => 'Solicitação de locação', 'chave' => 'renting_request', 'id' => 'new_renting_request',
        'campos' => ['name' => 'Nome', 'email' => 'E-mail', 'phone' => 'Telefone', 'company' => 'Empresa', 'equipment_id' => 'Equipamento',
                     'address' => 'Endereço', 'city' => 'Cidade', 'cargo_insurance' => 'Valor médio da carga (R$)', 'notes' => 'Observação'],
        'obrigatorios' => ['name', 'email', 'equipment_id'],
    ],
    'formulario-de-vistoria' => [
        'titulo' => 'Solicitação de vistoria', 'chave' => 'pricing_request', 'id' => 'new_pricing_request',
        'campos' => ['name' => 'Nome', 'email' => 'E-mail', 'phone' => 'Telefone', 'contact_reason' => 'Motivo do contato',
                     'address' => 'Endereço', 'city' => 'Cidade', 'cargo_insurance' => 'Valor médio da carga (R$)', 'notes' => 'Observação'],
        'obrigatorios' => ['name', 'email'],
    ],
];

$slug = (string)($_GET['formulario'] ?? '');
$ajax = (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
     || (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/javascript') === 0);

function responder(bool $ok, string $mensagem, string $slug, string $formId, bool $ajax): void
{
    if ($ajax) {
        header('Content-Type: text/javascript; charset=utf-8');
        header('Cache-Control: no-store');
        $titulo = $ok ? 'Mensagem enviada!' : 'Não foi possível enviar';
        $js = 'swal(' . json_encode($titulo, JSON_UNESCAPED_UNICODE) . ',' . json_encode($mensagem, JSON_UNESCAPED_UNICODE) . ',' . json_encode($ok ? 'success' : 'error') . ');';
        if ($ok && $formId !== '') {
            $js .= 'var f=document.getElementById(' . json_encode($formId) . ');if(f){f.reset();}';
        }
        echo $js;
    } else {
        // caminho relativo: funciona no dominio principal ou em subpasta
        $destino = '../' . ($slug !== '' ? $slug . '/' : '') . '?envio=' . ($ok ? 'ok' : 'erro') . '&msg=' . rawurlencode($mensagem);
        header('Location: ' . $destino, true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($formularios[$slug])) {
    http_response_code(404);
    readfile(dirname(__DIR__) . '/404.html');
    exit;
}
$form = $formularios[$slug];

// O PHP descarta o POST inteiro quando o anexo passa do limite do servidor
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    responder(false, 'O arquivo anexado é grande demais. Envie um arquivo menor.', $slug, $form['id'], $ajax);
}

$dadosDir = __DIR__ . '/dados';
if (!is_dir($dadosDir)) { @mkdir($dadosDir, 0755, true); }
// garante que a pasta de envios nunca fique aberta ao navegador
if (!is_file($dadosDir . '/.htaccess')) {
    @file_put_contents($dadosDir . '/.htaccess', "Require all denied\nDeny from all\n");
}

// Limite simples de envios por IP
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$arqLimite = $dadosDir . '/limite-' . md5($ip) . '.json';
$agora = time();
$historico = is_file($arqLimite) ? (json_decode((string)@file_get_contents($arqLimite), true) ?: []) : [];
$historico = array_values(array_filter($historico, fn($t) => is_int($t) && $t > $agora - 600));
if (count($historico) >= (int)$config['limite_envios']) {
    responder(false, 'Muitos envios em pouco tempo. Aguarde alguns minutos e tente novamente.', $slug, $form['id'], $ajax);
}

// Leitura e limpeza dos campos
$entrada = $_POST[$form['chave']] ?? [];
if (!is_array($entrada)) { $entrada = []; }
$valores = [];
foreach ($form['campos'] as $campo => $rotulo) {
    $v = $entrada[$campo] ?? '';
    $v = is_string($v) ? trim(str_replace("\0", '', $v)) : '';
    $valores[$campo] = mb_substr($v, 0, 5000);
}

$erros = [];
foreach ($form['obrigatorios'] as $campo) {
    if ($valores[$campo] === '') { $erros[] = $form['campos'][$campo] . ' não pode ficar em branco'; }
}
if ($valores['email'] !== '' && !filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'E-mail não é válido';
}
if (isset($valores['equipment_id']) && $valores['equipment_id'] !== '') {
    if (!isset($equipamentos[$valores['equipment_id']])) { $erros[] = 'Equipamento não é válido'; }
    else { $valores['equipment_id'] = $equipamentos[$valores['equipment_id']]; }
}

// Anexo (curriculo)
$anexo = null;
if (!empty($form['anexo'])) {
    $f = $_FILES[$form['chave']] ?? null;
    $campoAnexo = $form['anexo'];
    if ($f && isset($f['error'][$campoAnexo]) && $f['error'][$campoAnexo] !== UPLOAD_ERR_NO_FILE) {
        $erro = $f['error'][$campoAnexo];
        $nomeOriginal = (string)$f['name'][$campoAnexo];
        $ext = strtolower(pathinfo($nomeOriginal, PATHINFO_EXTENSION));
        if ($erro === UPLOAD_ERR_INI_SIZE || $erro === UPLOAD_ERR_FORM_SIZE || $f['size'][$campoAnexo] > $config['anexo_max_mb'] * 1048576) {
            $erros[] = 'O arquivo anexado passa de ' . $config['anexo_max_mb'] . ' MB';
        } elseif ($erro !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'][$campoAnexo])) {
            $erros[] = 'Não foi possível receber o arquivo anexado';
        } elseif (!in_array($ext, $config['anexo_tipos'], true)) {
            $erros[] = 'Tipo de arquivo não aceito. Envie ' . strtoupper(implode(', ', $config['anexo_tipos']));
        } else {
            $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', pathinfo($nomeOriginal, PATHINFO_FILENAME)) ?: 'curriculo';
            $anexo = ['tmp' => $f['tmp_name'][$campoAnexo], 'nome' => mb_substr($base, 0, 80) . '.' . $ext];
        }
    }
}

if ($erros) {
    responder(false, implode(". ", $erros) . '.', $slug, $form['id'], $ajax);
}

$historico[] = $agora;
@file_put_contents($arqLimite, json_encode($historico), LOCK_EX);

// Copia local
$idEnvio = date('Ymd-His') . '-' . bin2hex(random_bytes(3));
$anexoSalvo = '';
if (!empty($config['salvar_copia'])) {
    if ($anexo) {
        $anexoSalvo = $idEnvio . '-' . $anexo['nome'];
        if (@move_uploaded_file($anexo['tmp'], $dadosDir . '/' . $anexoSalvo)) { $anexo['tmp'] = $dadosDir . '/' . $anexoSalvo; }
        else { $anexoSalvo = ''; }
    }
    $csv = $dadosDir . '/' . $slug . '.csv';
    $novo = !is_file($csv);
    if ($fh = @fopen($csv, 'ab')) {
        if (flock($fh, LOCK_EX)) {
            if ($novo) { fwrite($fh, "\xEF\xBB\xBF"); fputcsv($fh, array_merge(['Data', 'IP'], array_values($form['campos']), ['Anexo']), ';'); }
            // Evita que planilhas interpretem o texto como formula
            $linha = array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, array_values($valores));
            fputcsv($fh, array_merge([date('d/m/Y H:i:s'), $ip], $linha, [$anexoSalvo]), ';');
            flock($fh, LOCK_UN);
        }
        fclose($fh);
    }
}

// E-mail
$limpar = fn(string $s): string => trim(preg_replace('/[\r\n]+/', ' ', $s));
$para = $config['destinatarios'][$slug] ?? '';
$assunto = '[Site Empremon] ' . $form['titulo'] . ' - ' . $limpar($valores['name']);
$corpo = $form['titulo'] . " enviado pelo site\r\n" . str_repeat('-', 40) . "\r\n";
foreach ($form['campos'] as $campo => $rotulo) {
    $corpo .= $rotulo . ': ' . ($valores[$campo] !== '' ? str_replace(["\r\n", "\r", "\n"], "\r\n", $valores[$campo]) : '(não informado)') . "\r\n";
}
if ($anexo) { $corpo .= 'Anexo: ' . $anexo['nome'] . "\r\n"; }
$corpo .= str_repeat('-', 40) . "\r\nEnviado em " . date('d/m/Y H:i') . ' - IP ' . $ip . "\r\n";

$cabecalhos = [
    'From: ' . mb_encode_mimeheader($limpar($config['remetente_nome']), 'UTF-8', 'B') . ' <' . $limpar($config['remetente']) . '>',
    'Reply-To: ' . $limpar($valores['email']),
    'MIME-Version: 1.0',
    'X-Mailer: PHP',
];
if ($anexo && is_readable($anexo['tmp'])) {
    $limite = 'b' . bin2hex(random_bytes(12));
    $cabecalhos[] = 'Content-Type: multipart/mixed; boundary="' . $limite . '"';
    $mensagem = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n$corpo\r\n"
        . "--$limite\r\nContent-Type: application/octet-stream; name=\"{$anexo['nome']}\"\r\nContent-Transfer-Encoding: base64\r\n"
        . "Content-Disposition: attachment; filename=\"{$anexo['nome']}\"\r\n\r\n"
        . chunk_split(base64_encode((string)file_get_contents($anexo['tmp']))) . "--$limite--\r\n";
} else {
    $cabecalhos[] = 'Content-Type: text/plain; charset=UTF-8';
    $cabecalhos[] = 'Content-Transfer-Encoding: 8bit';
    $mensagem = $corpo;
}
$falha = '';
if ($para === '') {
    $falha = 'sem destinatario configurado';
} elseif (!empty($config['smtp']['host'])) {
    $lista = array_values(array_filter(array_map('trim', explode(',', $para))));
    $todos = array_merge([
        'Date: ' . date('r'),
        'To: ' . implode(', ', $lista),
        'Subject: ' . mb_encode_mimeheader($assunto, 'UTF-8', 'B'),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($limpar($config['remetente']), '@'), 1) . '>',
    ], $cabecalhos);
    $falha = smtp_enviar($config['smtp'], $limpar($config['remetente']), $lista, implode("\r\n", $todos), $mensagem);
    if ($falha !== '') {
        // Registra o erro do SMTP e tenta pelo envio padrao da hospedagem, para o formulario nao parar
        @file_put_contents($dadosDir . '/erros.log', date('c') . " SMTP falhou ($slug, $idEnvio): $falha\n", FILE_APPEND | LOCK_EX);
        $falha = @mail($para, mb_encode_mimeheader($assunto, 'UTF-8', 'B'), $mensagem, implode("\r\n", $cabecalhos), '-f' . $limpar($config['remetente'])) ? '' : 'SMTP e mail() falharam';
    }
} elseif (!@mail($para, mb_encode_mimeheader($assunto, 'UTF-8', 'B'), $mensagem, implode("\r\n", $cabecalhos), '-f' . $limpar($config['remetente']))) {
    $falha = 'mail() recusou';
}
$enviado = $falha === '';

if (!$enviado) {
    @file_put_contents($dadosDir . '/erros.log', date('c') . " falha no envio de e-mail ($slug, $idEnvio): $falha\n", FILE_APPEND | LOCK_EX);
    responder(false, 'Tivemos um problema ao enviar sua mensagem. Por favor, ligue para 61 3262-1111 ou escreva para empremon@empremon.com.', $slug, $form['id'], $ajax);
}
responder(true, 'Recebemos seus dados e entraremos em contato em breve.', $slug, $form['id'], $ajax);
