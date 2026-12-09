<?php

namespace App\Filament\Support;

use App\Models\Project;
use Illuminate\Support\HtmlString;

/** Quadrado com o prefixo do projeto (ex.: "SV"), com uma das cores do Figma escolhida pelo prefixo. */
final class ProjectMonogram
{
    private const COLORS = ['#0d8b73', '#2f78b7', '#d28a2c', '#746a9d', '#b9574f', '#3f8f9c'];

    public static function color(Project $project): string
    {
        return self::COLORS[crc32((string) $project->code_prefix) % count(self::COLORS)];
    }

    public static function badge(Project $project, string $size = ''): HtmlString
    {
        return new HtmlString(sprintf(
            '<span class="geo-monogram %s" style="background:%s">%s</span>',
            e($size), self::color($project), e(mb_substr((string) $project->code_prefix, 0, 3)),
        ));
    }

    public static function withName(Project $project): HtmlString
    {
        $sub = $project->client ?: $project->municipality;

        return new HtmlString(sprintf(
            '<span class="geo-project">%s<span><b>%s</b>%s</span></span>',
            self::badge($project), e($project->name), $sub ? '<small>'.e($sub).'</small>' : '',
        ));
    }
}
