<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleAnalyticsService
{
    protected ?string $propertyId;

    protected ?string $credentialsPath;

    protected ?string $credentialsJson;

    protected int $cacheTtl = 3600; // 1 hour

    public function __construct()
    {
        $this->propertyId = config('services.google_analytics.property_id');
        $this->credentialsPath = config('services.google_analytics.credentials_path');
        $this->credentialsJson = config('services.google_analytics.credentials_json');
    }

    /**
     * Check if Google Analytics is properly configured in .env
     */
    public function isConfigured(): bool
    {
        if (empty($this->propertyId)) {
            return false;
        }

        if (! empty($this->credentialsPath) && file_exists(base_path($this->credentialsPath))) {
            return true;
        }

        if (! empty($this->credentialsJson) && json_validate($this->credentialsJson)) {
            return true;
        }

        return false;
    }

    /**
     * Get visitor statistics, cached for 1 hour.
     */
    public function getVisitorStats(int $days = 30, bool $forceRefresh = false): array
    {
        $cacheKey = "ga_visitor_stats_{$days}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($days) {
            if (! $this->isConfigured()) {
                return $this->getMockStats($days, false);
            }

            try {
                return $this->fetchRealAnalyticsData($days);
            } catch (\Throwable $e) {
                Log::warning('Google Analytics API fetch failed: '.$e->getMessage());
                $stats = $this->getMockStats($days, false);
                $stats['error_message'] = $e->getMessage();

                return $stats;
            }
        });
    }

    /**
     * Clear all visitor stats cache
     */
    public function clearCache(): void
    {
        Cache::forget('ga_visitor_stats_7');
        Cache::forget('ga_visitor_stats_30');
        Cache::forget('ga_visitor_stats_90');
    }

    /**
     * Fetch real analytics data from GA4 Data API
     */
    protected function fetchRealAnalyticsData(int $days): array
    {
        // Obtain OAuth token using Google Service Account JWT if credentials exist
        $accessToken = $this->getServiceAccountAccessToken();

        if (! $accessToken) {
            throw new \Exception('Gagal mendapatkan access token Google Service Account.');
        }

        $startDate = Carbon::now()->subDays($days)->format('Y-m-d');
        $endDate = Carbon::now()->format('Y-m-d');

        // Call Google Analytics Data API v1beta:runReport
        $url = "https://analyticsdata.googleapis.com/v1beta/properties/{$this->propertyId}:runReport";

        // Query daily trend
        $trendResponse = Http::withToken($accessToken)->post($url, [
            'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
            'dimensions' => [['name' => 'date']],
            'metrics' => [
                ['name' => 'activeUsers'],
                ['name' => 'sessions'],
                ['name' => 'screenPageViews'],
                ['name' => 'averageSessionDuration'],
            ],
            'orderBys' => [
                ['dimension' => ['dimensionName' => 'date'], 'desc' => false],
            ],
        ]);

        if (! $trendResponse->successful()) {
            throw new \Exception('GA4 API Error: '.($trendResponse->json('error.message') ?? $trendResponse->body()));
        }

        $trendData = $trendResponse->json();

        // Query top pages
        $pagesResponse = Http::withToken($accessToken)->post($url, [
            'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
            'dimensions' => [['name' => 'pagePath'], ['name' => 'pageTitle']],
            'metrics' => [
                ['name' => 'screenPageViews'],
                ['name' => 'activeUsers'],
                ['name' => 'bounceRate'],
            ],
            'limit' => 10,
            'orderBys' => [
                ['metric' => ['metricName' => 'screenPageViews'], 'desc' => true],
            ],
        ]);

        // Query device category
        $deviceResponse = Http::withToken($accessToken)->post($url, [
            'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
            'dimensions' => [['name' => 'deviceCategory']],
            'metrics' => [['name' => 'activeUsers']],
        ]);

        return $this->formatGA4Response($trendData, $pagesResponse->json() ?? [], $deviceResponse->json() ?? [], $days);
    }

    /**
     * Create JWT & exchange for Google OAuth access token
     */
    protected function getServiceAccountAccessToken(): ?string
    {
        $credentials = null;
        if (! empty($this->credentialsPath) && file_exists(base_path($this->credentialsPath))) {
            $credentials = json_decode(file_get_contents(base_path($this->credentialsPath)), true);
        } elseif (! empty($this->credentialsJson)) {
            $credentials = json_decode($this->credentialsJson, true);
        }

        if (! $credentials || empty($credentials['client_email']) || empty($credentials['private_key'])) {
            return null;
        }

        $now = time();
        $jwtHeader = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $jwtClaim = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $signature = '';
        $privateKey = openssl_pkey_get_private($credentials['private_key']);
        if (! $privateKey) {
            return null;
        }

        openssl_sign("{$jwtHeader}.{$jwtClaim}", $signature, $privateKey, OPENSSL_ALGO_SHA256);
        $jwt = "{$jwtHeader}.{$jwtClaim}.".$this->base64UrlEncode($signature);

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if ($response->successful()) {
            return $response->json('access_token');
        }

        return null;
    }

    /**
     * Encode string data into URL-safe Base64URL string (RFC 7519 standard for JWT).
     */
    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Format real GA4 API response
     */
    protected function formatGA4Response(array $trendData, array $pagesData, array $deviceData, int $days): array
    {
        $dates = [];
        $users = [];
        $sessions = [];
        $pageviews = [];

        $totalUsers = 0;
        $totalSessions = 0;
        $totalPageviews = 0;
        $totalDuration = 0;
        $rowCount = 0;

        foreach ($trendData['rows'] ?? [] as $row) {
            $rawDate = $row['dimensionValues'][0]['value'] ?? '';
            $dateLabel = Carbon::createFromFormat('Ymd', $rawDate)->format('d M');
            $dates[] = $dateLabel;

            $u = (int) ($row['metricValues'][0]['value'] ?? 0);
            $s = (int) ($row['metricValues'][1]['value'] ?? 0);
            $pv = (int) ($row['metricValues'][2]['value'] ?? 0);
            $dur = (float) ($row['metricValues'][3]['value'] ?? 0);

            $users[] = $u;
            $sessions[] = $s;
            $pageviews[] = $pv;

            $totalUsers += $u;
            $totalSessions += $s;
            $totalPageviews += $pv;
            $totalDuration += $dur;
            $rowCount++;
        }

        $avgDurationSec = $rowCount > 0 ? round($totalDuration / $rowCount) : 0;
        $avgDurationFormatted = sprintf('%02d:%02d', floor($avgDurationSec / 60), $avgDurationSec % 60);

        // Top pages
        $topPages = [];
        foreach ($pagesData['rows'] ?? [] as $row) {
            $topPages[] = [
                'path' => $row['dimensionValues'][0]['value'] ?? '/',
                'title' => $row['dimensionValues'][1]['value'] ?? 'Untitled',
                'pageviews' => (int) ($row['metricValues'][0]['value'] ?? 0),
                'users' => (int) ($row['metricValues'][1]['value'] ?? 0),
                'bounce_rate' => round(((float) ($row['metricValues'][2]['value'] ?? 0)) * 100, 1).'%',
            ];
        }

        // Devices
        $devices = [];
        $deviceColors = ['desktop' => '#00B7FF', 'mobile' => '#10B981', 'tablet' => '#F59E0B'];
        foreach ($deviceData['rows'] ?? [] as $row) {
            $category = strtolower($row['dimensionValues'][0]['value'] ?? 'other');
            $count = (int) ($row['metricValues'][0]['value'] ?? 0);
            $devices[] = [
                'category' => ucfirst($category),
                'users' => $count,
                'color' => $deviceColors[$category] ?? '#94A3B8',
            ];
        }

        return [
            'is_configured' => true,
            'is_demo' => false,
            'property_id' => $this->propertyId,
            'days' => $days,
            'last_updated' => Carbon::now()->isoFormat('D MMMM Y, HH:mm'),
            'totals' => [
                'users' => number_format($totalUsers),
                'sessions' => number_format($totalSessions),
                'pageviews' => number_format($totalPageviews),
                'avg_duration' => $avgDurationFormatted,
            ],
            'chart' => [
                'dates' => $dates,
                'users' => $users,
                'sessions' => $sessions,
                'pageviews' => $pageviews,
            ],
            'top_pages' => $topPages,
            'devices' => $devices,
        ];
    }

    /**
     * Fallback realistic mock stats when API key is not yet configured
     */
    public function getMockStats(int $days = 30, bool $configured = false): array
    {
        $dates = [];
        $users = [];
        $sessions = [];
        $pageviews = [];

        $baseUsers = 180;
        $totalUsers = 0;
        $totalSessions = 0;
        $totalPageviews = 0;

        for ($i = $days; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $dates[] = $date->format('d M');

            // Weekend vs weekday pattern
            $isWeekend = $date->isWeekend();
            $variation = rand(-25, 35);
            $dailyUsers = max(40, $baseUsers + ($isWeekend ? -50 : 20) + $variation);
            $dailySessions = (int) round($dailyUsers * 1.35 + rand(5, 20));
            $dailyPv = (int) round($dailySessions * 2.8 + rand(10, 40));

            $users[] = $dailyUsers;
            $sessions[] = $dailySessions;
            $pageviews[] = $dailyPv;

            $totalUsers += $dailyUsers;
            $totalSessions += $dailySessions;
            $totalPageviews += $dailyPv;
        }

        return [
            'is_configured' => $configured,
            'is_demo' => true,
            'property_id' => $this->propertyId ?: 'G-XXXXXXXXXX (Belum disetel)',
            'days' => $days,
            'last_updated' => Carbon::now()->isoFormat('D MMMM Y, HH:mm').' (Data Pratinjau / Demo)',
            'totals' => [
                'users' => number_format($totalUsers),
                'sessions' => number_format($totalSessions),
                'pageviews' => number_format($totalPageviews),
                'avg_duration' => '02:48',
            ],
            'chart' => [
                'dates' => $dates,
                'users' => $users,
                'sessions' => $sessions,
                'pageviews' => $pageviews,
            ],
            'top_pages' => [
                ['path' => '/', 'title' => 'Beranda - Portal Utama', 'pageviews' => (int) round($totalPageviews * 0.38), 'users' => (int) round($totalUsers * 0.42), 'bounce_rate' => '34.2%'],
                ['path' => '/artikel', 'title' => 'Daftar Artikel & Blog Wawasan', 'pageviews' => (int) round($totalPageviews * 0.22), 'users' => (int) round($totalUsers * 0.26), 'bounce_rate' => '41.5%'],
                ['path' => '/artikel/panduan-seo-pemula', 'title' => 'Panduan SEO Pemula 2026 Lengkap', 'pageviews' => (int) round($totalPageviews * 0.15), 'users' => (int) round($totalUsers * 0.18), 'bounce_rate' => '28.4%'],
                ['path' => '/kontak', 'title' => 'Hubungi Kami & Konsultasi', 'pageviews' => (int) round($totalPageviews * 0.09), 'users' => (int) round($totalUsers * 0.10), 'bounce_rate' => '22.1%'],
                ['path' => '/tentang-kami', 'title' => 'Tentang Perusahaan & Tim', 'pageviews' => (int) round($totalPageviews * 0.06), 'users' => (int) round($totalUsers * 0.07), 'bounce_rate' => '45.0%'],
            ],
            'devices' => [
                ['category' => 'Desktop', 'users' => (int) round($totalUsers * 0.58), 'color' => '#00B7FF'],
                ['category' => 'Mobile', 'users' => (int) round($totalUsers * 0.36), 'color' => '#10B981'],
                ['category' => 'Tablet', 'users' => (int) round($totalUsers * 0.06), 'color' => '#F59E0B'],
            ],
        ];
    }
}
