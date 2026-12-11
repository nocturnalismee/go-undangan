<?php

namespace App\Enums;

enum UploadCategory: string
{
    case InvitationImage = 'invitation-image';
    case PaymentProof = 'payment-proof';
    case PrivateDocument = 'private-document';

    public function visibility(): AssetVisibility
    {
        return match ($this) {
            self::InvitationImage => AssetVisibility::Public,
            self::PaymentProof, self::PrivateDocument => AssetVisibility::Private,
        };
    }

    /** @return list<string> */
    public function allowedMimeTypes(): array
    {
        return match ($this) {
            self::InvitationImage => ['image/jpeg', 'image/png', 'image/webp'],
            self::PaymentProof => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
            self::PrivateDocument => ['application/pdf'],
        };
    }

    public function maxKilobytes(): int
    {
        return match ($this) {
            self::InvitationImage => 10_240,
            self::PaymentProof => 5_120,
            self::PrivateDocument => 10_240,
        };
    }
}
