<?php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TraVfd;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class SubmitTraVfd extends Command
{
    protected $signature = 'tra:vfd-submit {operation} {payload} {ack_file}';
    protected $description = 'Submit a prepared TRA VFD XML file on the server';

    public function handle(): int
    {
        $operation = $this->argument('operation');
        if (!in_array($operation, ['register', 'receipt', 'z-report'], true)) {
            $this->error('Choose register, receipt, or z-report.');
            return self::INVALID;
        }

        $client = new TraVfd(config('tra_vfd'), static function ($url, $headers, $body) {
            $response = Http::connectTimeout(5)->timeout(25)->withoutRedirecting()
                ->withHeaders($headers)->withBody($body, $headers['Content-Type'])
                ->post($url);
            return [$response->status(), $response->body()];
        });

        try {
            $client->submitFile($operation, $this->argument('payload'), $this->argument('ack_file'));
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
        $this->info('TRA returned ACKCODE 0. Acknowledgment saved.');
        return self::SUCCESS;
    }
}
