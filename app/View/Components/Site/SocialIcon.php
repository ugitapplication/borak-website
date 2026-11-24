<?php

namespace App\View\Components\Site;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SocialIcon extends Component
{
    /**
     * Create a new component instance.
     *
     * @param  string  $label  The platform name, e.g. "Facebook". Used for the
     *                         accessible label and to pick the brand glyph;
     *                         unknown labels fall back to a globe glyph.
     * @param  string  $url  The profile URL the icon links to.
     * @param  string  $variant  "dark" for dark surfaces (menu overlay, site
     *                           footer) or "light" for light surfaces
     *                           (contact page).
     */
    public function __construct(
        public string $label,
        public string $url,
        public string $variant = 'dark',
    ) {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.site.social-icon');
    }
}
