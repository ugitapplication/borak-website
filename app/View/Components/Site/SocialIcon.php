<?php

namespace App\View\Components\Site;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SocialIcon extends Component
{
    /**
     * @param  string  $label  The platform name. Used for the accessible label
     *                         and to pick the brand glyph; unknown labels fall
     *                         back to a globe glyph.
     * @param  string  $variant  "dark" for dark surfaces (menu overlay, site
     *                           footer) or "light" for light surfaces
     *                           (contact page).
     */
    public function __construct(
        public string $label,
        public string $url,
        public string $variant = 'dark',
    ) {}

    public function render(): View|Closure|string
    {
        return view('components.site.social-icon');
    }
}
