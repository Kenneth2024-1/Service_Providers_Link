<?php
if (!function_exists('messaging_can_contact')) {
    function messaging_can_contact(PDO $pdo, int $currentUserId, string $currentRole, int $otherUserId): bool
    {
        if ($currentUserId <= 0 || $otherUserId <= 0 || $currentUserId === $otherUserId) {
            return false;
        }

        if ($currentRole === 'client') {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM bookings b
                JOIN jobs j ON b.job_id = j.id
                WHERE j.client_id = ?
                  AND b.provider_id = ?
                LIMIT 1
            ");
            $stmt->execute([$currentUserId, $otherUserId]);

            return (bool) $stmt->fetchColumn();
        }

        if ($currentRole === 'provider') {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM bookings b
                JOIN jobs j ON b.job_id = j.id
                WHERE b.provider_id = ?
                  AND j.client_id = ?
                LIMIT 1
            ");
            $stmt->execute([$currentUserId, $otherUserId]);

            return (bool) $stmt->fetchColumn();
        }

        return false;
    }
}

if (!function_exists('messaging_get_allowed_contacts')) {
    function messaging_get_allowed_contacts(PDO $pdo, int $currentUserId, string $currentRole): array
    {
        if ($currentRole === 'client') {
            $stmt = $pdo->prepare("
                SELECT DISTINCT u.id, u.full_name, u.role
                FROM users u
                JOIN bookings b ON b.provider_id = u.id
                JOIN jobs j ON b.job_id = j.id
                WHERE j.client_id = ?
                  AND u.role = 'provider'
                ORDER BY u.full_name ASC
            ");
            $stmt->execute([$currentUserId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($currentRole === 'provider') {
            $stmt = $pdo->prepare("
                SELECT DISTINCT u.id, u.full_name, u.role
                FROM users u
                JOIN jobs j ON j.client_id = u.id
                JOIN bookings b ON b.job_id = j.id
                WHERE b.provider_id = ?
                  AND u.role = 'client'
                ORDER BY u.full_name ASC
            ");
            $stmt->execute([$currentUserId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return [];
    }
}
