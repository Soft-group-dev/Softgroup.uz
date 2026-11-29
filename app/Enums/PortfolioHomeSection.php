<?php

namespace App\Enums;

enum PortfolioHomeSection: string
{
    case Home = 'home';
    case Services = 'services';
    case Work = 'work';
    case About = 'about';
    case Expertise = 'expertise';
    case Principles = 'principles';
    case Journey = 'journey';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Expertise => __('portfolio.technologies'),
            self::Principles => __('admin.sections.principles'),
            default => __('portfolio.nav.'.$this->value),
        };
    }

    public function visibilityKey(): string
    {
        return 'section_'.$this->value.'_visible';
    }
}
