<?php
declare(strict_types=1);

use chillerlan\QRCode\{QRCode, QROptions};
use chillerlan\QRCode\Output\QRGdImagePNG;
use Dompdf\{Dompdf, Options};
use PHPMailer\PHPMailer\PHPMailer;

function verify_url(array $payment): string
{
    return rtrim(config()['base_url'], '/') . '/verify/' . $payment['verify_token'];
}

/** White version of the logo for embedding in Dompdf PDFs (CSS filter not supported). */
function white_logo_base64(string $file): string
{
    $raw = file_get_contents($file);
    $img = @imagecreatefromstring($raw);
    if (!$img) {
        return 'data:' . mime_content_type($file) . ';base64,' . base64_encode($raw);
    }
    imagesavealpha($img, true);
    // Convert each non-transparent pixel to white
    $w = imagesx($img); $h = imagesy($img);
    for ($x = 0; $x < $w; $x++) {
        for ($y = 0; $y < $h; $y++) {
            $c = imagecolorat($img, $x, $y);
            $a = ($c >> 24) & 0x7F;
            if ($a < 100) { // not fully transparent
                imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, 255, 255, 255, $a));
            }
        }
    }
    ob_start();
    imagepng($img);
    $png = ob_get_clean();
    imagedestroy($img);
    return 'data:image/png;base64,' . base64_encode($png);
}

/** The receipt body, shared by the on-screen page and the PDF. */
function receipt_html(array $p, bool $pdfMode = false): string
{
    $company = config()['company'];
    $qr = (new QRCode(new QROptions(['outputInterface' => QRGdImagePNG::class, 'scale' => 4, 'outputBase64' => true])))
        ->render(verify_url($p));
    $logo = '';
    $file = logo_path();
    if ($file !== '') {
        if ($pdfMode) {
            $logo = white_logo_base64($file);
        } else {
            $logo = 'data:' . mime_content_type($file) . ';base64,' . base64_encode(file_get_contents($file));
        }
    }
    ob_start();
    require ROOT . '/templates/receipt_body.php';
    return ob_get_clean();
}

function receipt_pdf(array $p): string
{
    $options = new Options();
    $options->set('isRemoteEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('tempDir', ROOT . '/storage');
    $pdf = new Dompdf($options);
    $css = file_get_contents(ROOT . '/public/assets/receipt.css');
    $pdf->loadHtml('<!doctype html><meta charset="utf-8"><style>@page{margin:28px}' . $css . '</style>' . receipt_html($p, true));
    $pdf->setPaper('A5', 'portrait');
    $pdf->render();
    return $pdf->output();
}

function email_receipt(array $p, string $to): void
{
    $smtp = config()['smtp'];
    if ($smtp['host'] === '') {
        throw new UserError('Email is not set up yet. Add the SMTP details to config.php.');
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        throw new UserError('This client has no valid email address.');
    }
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->CharSet = 'UTF-8';
        $mail->Host = $smtp['host'];
        $mail->Port = $smtp['port'];
        $mail->SMTPSecure = $smtp['secure'];
        $mail->SMTPAutoTLS = $smtp['secure'] !== '';
        $mail->SMTPAuth = $smtp['username'] !== '';
        $mail->Username = $smtp['username'];
        $mail->Password = $smtp['password'];
        $mail->Timeout = 15;
        $mail->setFrom($smtp['from_email'], $smtp['from_name']);
        $mail->addAddress($to, $p['client_name']);
        $mail->Subject = 'Payment receipt ' . $p['receipt_no'];
        $mail->Body = "Dear {$p['client_name']},\n\nWe have received " . money((int) $p['amount_cents'])
            . ". Your receipt is attached.\n\nYou can verify it at " . verify_url($p)
            . "\n\nRegards,\n" . config()['company']['name'];
        $mail->addStringAttachment(receipt_pdf($p), $p['receipt_no'] . '.pdf', 'base64', 'application/pdf');
        $mail->send();
    } catch (PHPMailer\PHPMailer\Exception $ex) {
        error_log('Mail failed: ' . $ex->getMessage());
        throw new UserError('The email could not be sent. Check the SMTP settings.');
    }
}
