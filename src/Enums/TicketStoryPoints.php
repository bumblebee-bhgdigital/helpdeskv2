<?php

namespace Platform\Helpdesk\Enums;

enum TicketStoryPoints: string
{
    case XS = 'xs';
    case S = 's';
    case M = 'm';
    case L = 'l';
    case XL = 'xl';
    case XXL = 'xxl';

    public function label(): string
    {
        return strtoupper($this->value);
    }

    public function points(): int
    {
        return match($this) {
            self::XS => 1,
            self::S => 2,
            self::M => 3,
            self::L => 5,
            self::XL => 8,
            self::XXL => 13,
        };
    }

    public function value(): int
    {
        return $this->points();
    }

    /**
     * Darf die KI diese Schätzung ohne menschliche Freigabe direkt übernehmen?
     * Nur kleine Tickets (XS/S) — größere gehen als Vorschlag in die Sizing-Freigabe
     * (Human-in-the-Loop). Bewusst am Enum statt in Config: Autonomie-Schwelle ist eine
     * Governance-Entscheidung, keine Betriebsschraube. Siehe docs/adr/0005.
     */
    public function isAiAutoApplicable(): bool
    {
        return match ($this) {
            self::XS, self::S => true,
            default => false,
        };
    }

    /**
     * Tailwind-Klassen für Story-Points-Badges (analog TicketPriority::badgeClasses()).
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::XS, self::S => 'bg-emerald-100 text-emerald-800',
            self::M => 'bg-blue-100 text-blue-800',
            self::L => 'bg-amber-100 text-amber-800',
            self::XL, self::XXL => 'bg-red-100 text-red-800',
        };
    }

    /**
     * Kurze Skalen-Erklärung für den KI-Prompt (Aufwandsschätzung).
     */
    public static function scaleHint(): string
    {
        return 'XS = trivial (Minuten), S = klein (in einem Rutsch lösbar), '
            . 'M = mittel (mehrere Schritte), L = groß (mehrere Systeme/Rücksprachen), '
            . 'XL = sehr groß, XXL = Projekt-Charakter.';
    }

    /**
     * Wie tryFrom(), toleriert aber typische LLM-Ausgaben: Groß/Kleinschreibung, englische
     * Größen-Aliase und Fibonacci-Punktzahlen (1|2|3|5|8|13).
     */
    public static function tryFromWithAlias(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $v = strtolower(trim($value));

        $aliases = [
            'extra small' => self::XS, 'extrasmall' => self::XS, 'xsmall' => self::XS,
            'small' => self::S,
            'medium' => self::M, 'mittel' => self::M,
            'large' => self::L, 'gross' => self::L, 'groß' => self::L,
            'extra large' => self::XL, 'xlarge' => self::XL,
            'extra extra large' => self::XXL, 'xxlarge' => self::XXL,
            '1' => self::XS, '2' => self::S, '3' => self::M,
            '5' => self::L, '8' => self::XL, '13' => self::XXL,
        ];

        return self::tryFrom($v) ?? ($aliases[$v] ?? null);
    }
}
