<?php

declare(strict_types=1);

namespace Kanso\Mail;

use Kanso\Core\Config;
use RuntimeException;

final class SmtpMailer implements Mailer
{
    private const TIMEOUT = 15;

    private $socket = null;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $encryption,
        private readonly string $username,
        private readonly string $password,
        private readonly string $fromAddress,
        private readonly string $fromName
    ) {
    }

    public static function fromConfig(Config $config): self
    {
        return new self(
            $config->require('MAIL_HOST'),
            $config->int('MAIL_PORT', 465),
            strtolower($config->get('MAIL_ENCRYPTION', 'ssl')),
            $config->get('MAIL_USERNAME', ''),
            $config->get('MAIL_PASSWORD', ''),
            $config->require('MAIL_FROM_ADDRESS'),
            $config->get('MAIL_FROM_NAME', 'Kanso')
        );
    }

    public function send(Message $message): void
    {
        $this->connect();

        try {
            $this->expect(220);
            $this->hello();

            if ($this->encryption === 'tls') {
                $this->command('STARTTLS', 220);

                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new RuntimeException('Could not start TLS with the mail server.');
                }

                $this->hello();
            }

            if ($this->username !== '') {
                $this->command('AUTH LOGIN', 334);
                $this->command(base64_encode($this->username), 334);
                $this->command(base64_encode($this->password), 235);
            }

            $this->command('MAIL FROM:<' . $this->fromAddress . '>', 250);
            $this->command('RCPT TO:<' . $message->toEmail . '>', [250, 251]);
            $this->command('DATA', 354);
            $this->write($this->dotStuff($this->build($message)) . "\r\n.");
            $this->expect(250);
            $this->command('QUIT', 221);
        } finally {
            $this->disconnect();
        }
    }

    private function connect(): void
    {
        $scheme = $this->encryption === 'ssl' ? 'ssl' : 'tcp';
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $socket = @stream_socket_client(
            "{$scheme}://{$this->host}:{$this->port}",
            $errorCode,
            $errorMessage,
            self::TIMEOUT,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($socket === false) {
            throw new RuntimeException("Could not connect to the mail server: {$errorMessage} ({$errorCode})");
        }

        stream_set_timeout($socket, self::TIMEOUT);
        $this->socket = $socket;
    }

    private function disconnect(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }

        $this->socket = null;
    }

    private function hello(): void
    {
        $this->command('EHLO ' . (gethostname() ?: 'localhost'), 250);
    }

    private function command(string $command, int|array $expected): string
    {
        $this->write($command);

        return $this->expect($expected);
    }

    private function write(string $data): void
    {
        if (fwrite($this->socket, $data . "\r\n") === false) {
            throw new RuntimeException('Could not write to the mail server.');
        }
    }

    private function expect(int|array $expected): string
    {
        $response = '';

        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;

            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        $code = (int) substr($response, 0, 3);

        if (!in_array($code, (array) $expected, true)) {
            throw new RuntimeException('Unexpected mail server response: ' . trim($response));
        }

        return $response;
    }

    private function build(Message $message): string
    {
        $boundary = 'kanso-' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($this->fromAddress, '@') ?: '@localhost', 1);

        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $this->address($this->fromAddress, $this->fromName),
            'To: ' . $this->address($message->toEmail, $message->toName),
            'Subject: ' . $this->encodeHeader($message->subject),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $body = [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($message->text))),
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($message->html))),
            '--' . $boundary . '--',
        ];

        return implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $body);
    }

    private function address(string $email, string $name): string
    {
        $email = str_replace(["\r", "\n", '<', '>'], '', $email);

        return $name === '' ? "<{$email}>" : $this->encodeHeader($name) . " <{$email}>";
    }

    private function encodeHeader(string $value): string
    {
        $value = str_replace(["\r", "\n"], '', $value);

        return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
    }

    private function dotStuff(string $data): string
    {
        return preg_replace('/^\./m', '..', $data);
    }
}
