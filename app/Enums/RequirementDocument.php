<?php

namespace App\Enums;

/** Documents a student submits for enrollment. The value is saved in attachments.document_type. */
enum RequirementDocument: string
{
    case BIRTH_CERTIFICATE = 'birth_certificate';
    case GOOD_MORAL = 'good_moral';
    case FORM_137 = 'form_137';
    case FORM_138 = 'form_138';
    case ID_PICTURE = 'id_picture';

    public function label(): string
    {
        return match ($this) {
            self::BIRTH_CERTIFICATE => 'Birth Certificate',
            self::GOOD_MORAL => 'Good Moral Certificate',
            self::FORM_137 => 'Form 137',
            self::FORM_138 => 'Report Card (Form 138)',
            self::ID_PICTURE => '2x2 ID Photo',
        };
    }
}
