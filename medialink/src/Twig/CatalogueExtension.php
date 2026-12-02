<?php
namespace App\Twig;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
final class CatalogueExtension extends AbstractExtension
{
    public function getFilters(): array { return [new TwigFilter('json_decode_catalogue', static fn(mixed $v): array => is_array($v) ? $v : (json_decode((string)$v,true) ?: []))]; }
}
