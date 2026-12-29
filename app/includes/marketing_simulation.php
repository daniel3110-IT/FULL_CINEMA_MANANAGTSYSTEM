<?php

/**
 * Rev. 108: Single unified Marketing Simulation engine.
 *
 * One reusable module used by the simulation container across all views.
 * Pure simulation: never sends real messages, never mutates production metrics.
 * Supports time-travel (date override) for past/current/upcoming campaigns.
 */

declare(strict_types=1);

require_once __DIR__ . '/marketing_ads_lib.php';

final class MarketingSimulation
{
    private string $simDate;
    private ?int $simLocationId;

    public function __construct(?string $overrideDate = null, ?int $locationId = null)
    {
        $this->simDate = $this->validDate($overrideDate) ?? date('Y-m-d');
        $this->simLocationId = $locationId;
    }

    private function validDate(?string $d): ?string
    {
        if ($d !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1) {
            return $d;
        }
        return null;
    }

    public function setTimeTravel(string $date): void
    {
        $v = $this->validDate($date);
        if ($v !== null) {
            $this->simDate = $v;
        }
    }

    /** @return array{date:string,location_id:?int} */
    public function getContext(): array
    {
        return ['date' => $this->simDate, 'location_id' => $this->simLocationId];
    }

    /** Lobby display playback rotation (ordered by priority + slot weight). */
    public function simulateLobbyPlayback(): array
    {
        $ads = marketing_active_ads_for_context('lobby', $this->simLocationId, $this->simDate);
        $loop = 0;
        $schedule = [];
        foreach ($ads as $ad) {
            $weight = max(1, (int)($ad['slot_weight'] ?? 1));
            for ($i = 0; $i < $weight; $i++) {
                $loop += 10;
                $schedule[] = [
                    'ad_id' => (int)$ad['ad_id'],
                    'title' => (string)$ad['title'],
                    'type' => (string)$ad['type'],
                    'at_sec' => $loop,
                ];
            }
        }
        return ['schedule' => $schedule, 'total_loop_sec' => $loop];
    }

    /** Website ad slots for desktop/mobile. */
    public function simulateWebSlots(string $deviceType = 'desktop'): array
    {
        $ads = marketing_active_ads_for_context('web', $this->simLocationId, $this->simDate);
        $slots = [];
        foreach ($ads as $ad) {
            $slots[] = [
                'ad_id' => (int)$ad['ad_id'],
                'title' => (string)$ad['title'],
                'type' => (string)$ad['type'],
                'placement' => $deviceType === 'mobile' ? 'inline' : 'sidebar',
            ];
        }
        return ['device' => $deviceType, 'slots' => $slots];
    }

    /** Social output preview for a scheduled post. */
    public function simulateSocialOutput(int $postId): array
    {
        try {
            $stmt = pdo()->prepare('SELECT * FROM social_posts WHERE post_id = ? LIMIT 1');
            $stmt->execute([$postId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($row === null) {
                return ['ok' => false, 'post' => null];
            }
            return ['ok' => true, 'post' => [
                'platform' => (string)$row['platform'],
                'caption' => (string)$row['caption'],
                'hashtags' => (string)$row['hashtags'],
                'media_path' => (string)$row['media_path'],
                'aspect_ratio' => (string)$row['aspect_ratio'],
            ]];
        } catch (Throwable) {
            return ['ok' => false, 'post' => null];
        }
    }

    /** Email inbox mockup data. */
    public function simulateEmailInbox(int $emailId): array
    {
        try {
            $stmt = pdo()->prepare('SELECT * FROM email_campaigns WHERE email_id = ? LIMIT 1');
            $stmt->execute([$emailId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($row === null) {
                return ['ok' => false, 'email' => null];
            }
            return ['ok' => true, 'email' => [
                'name' => (string)$row['name'],
                'subject' => (string)$row['subject_line'],
                'body' => (string)$row['body_template'],
            ]];
        } catch (Throwable) {
            return ['ok' => false, 'email' => null];
        }
    }

    /** WhatsApp chat bubble preview. */
    public function simulateWhatsAppChat(int $broadcastId): array
    {
        try {
            $stmt = pdo()->prepare('SELECT * FROM messenger_broadcasts WHERE broadcast_id = ? LIMIT 1');
            $stmt->execute([$broadcastId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($row === null) {
                return ['ok' => false, 'message' => null];
            }
            return ['ok' => true, 'message' => [
                'text' => (string)$row['message_text'],
                'deep_link' => (string)$row['deep_link'],
                'media_path' => (string)$row['media_path'],
                'opt_in' => (int)$row['opt_in_required'] === 1,
            ]];
        } catch (Throwable) {
            return ['ok' => false, 'message' => null];
        }
    }

    /** Campaign delivery plan across all channels for simDate. */
    public function simulateCampaignDelivery(int $campaignId): array
    {
        $channels = ['web', 'lobby', 'preshow', 'social', 'email', 'whatsapp', 'print'];
        $plan = [];
        foreach ($channels as $ch) {
            $ads = marketing_active_ads_for_context($ch, $this->simLocationId, $this->simDate);
            $plan[$ch] = array_map(static fn(array $a): array => [
                'ad_id' => (int)$a['ad_id'],
                'title' => (string)$a['title'],
            ], $ads);
        }
        return ['campaign_id' => $campaignId, 'date' => $this->simDate, 'plan' => $plan];
    }
}
