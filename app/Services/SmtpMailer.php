<?php
declare(strict_types=1);

final class SmtpMailer
{
    public static function isConfigured(): bool
    {
        return (string) getenv('SMTP_HOST') !== '' && (string) getenv('MAIL_FROM') !== '';
    }

    public function send(string $recipient, string $subject, string $message): void
    {
        $host = (string) getenv('SMTP_HOST');
        $port = (int) (getenv('SMTP_PORT') ?: 587);
        $encryption = strtolower((string) (getenv('SMTP_ENCRYPTION') ?: 'tls'));
        $username = (string) getenv('SMTP_USERNAME');
        $password = (string) getenv('SMTP_PASSWORD');
        $from = (string) getenv('MAIL_FROM');
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL) || !in_array($encryption, ['tls','ssl','none'], true)) {
            throw new RuntimeException('Invalid SMTP recipient, sender, or encryption configuration.');
        }

        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $socket = @stream_socket_client($transport . $host . ':' . $port, $errorCode, $errorMessage, 10, STREAM_CLIENT_CONNECT);
        if (!$socket) {
            throw new RuntimeException('Could not connect to SMTP server: ' . $errorMessage, $errorCode);
        }
        stream_set_timeout($socket, 10);
        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ancu-realty', [250]);
            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Could not establish SMTP TLS.');
                }
                $this->command($socket, 'EHLO ancu-realty', [250]);
            }
            if ($username !== '') {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($username), [334]);
                $this->command($socket, base64_encode($password), [235]);
            }
            $this->command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $recipient . '>', [250,251]);
            $this->command($socket, 'DATA', [354]);
            $subjectHeader = '=?UTF-8?B?' . base64_encode(str_replace(["\r","\n"], '', $subject)) . '?=';
            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'From: An Cu Realty <' . $from . '>',
                'To: ' . $recipient,
                'Subject: ' . $subjectHeader,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ];
            $body = preg_replace('/(?m)^\./', '..', str_replace(["\r\n","\r"], "\n", $message)) ?? $message;
            $body = str_replace("\n", "\r\n", $body);
            fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    private function command($socket, string $command, array $expected): string
    {
        fwrite($socket, $command . "\r\n");
        return $this->expect($socket, $expected);
    }

    private function expect($socket, array $expected): string
    {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                throw new RuntimeException('SMTP server closed the connection unexpectedly.');
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('SMTP request failed with response code ' . $code . '.');
        }
        return $response;
    }
}
