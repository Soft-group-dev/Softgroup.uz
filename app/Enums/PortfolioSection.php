<?php

namespace App\Enums;

enum PortfolioSection: string
{
    case Services = 'services';
    case Projects = 'projects';
    case Skills = 'skills';
    case Journey = 'journey';
    case Principles = 'principles';

    /** @return array<string, string> */
    public function translatedFields(): array
    {
        return match ($this) {
            self::Services => ['name' => 'text', 'text' => 'rich'],
            self::Projects => [
                'name' => 'text', 'about' => 'rich', 'category' => 'text', 'role' => 'rich-inline',
                'problem' => 'rich', 'solution' => 'rich',
                'architecture' => 'lines', 'challenges' => 'lines', 'outcomes' => 'lines', 'docs' => 'rich',
            ],
            self::Skills => ['name' => 'text', 'established' => 'lines', 'learning' => 'lines'],
            self::Journey => ['name' => 'text', 'when' => 'text', 'text' => 'rich'],
            self::Principles => ['name' => 'rich-inline'],
        };
    }

    /** @return array<string, string> */
    public function sharedFields(): array
    {
        return match ($this) {
            self::Projects => ['year' => 'year', 'github' => 'url', 'live' => 'domain', 'stack' => 'lines', 'images' => 'urls'],
            default => [],
        };
    }
}
