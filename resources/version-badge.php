<?php

/**
 * Shows the package version (for example v7.0.0) in the sidebar badge instead
 * of the bundled Adminer version. The Adminer version moves to the badge
 * tooltip. Adminer's "newer version available" link is hidden: the core is
 * bundled with this package, so it is upgraded by upgrading the package.
 */
class AdminerVersionBadge
{
    protected $version;

    public function __construct($version)
    {
        $this->version = (string) $version;
    }

    public function head()
    {
        echo Adminer\script("document.addEventListener('DOMContentLoaded', function () {
	var badge = document.querySelector('#menu .version');
	if (!badge || !badge.firstChild || badge.firstChild.nodeType !== 3) return;
	badge.title = 'Adminer ' + badge.firstChild.nodeValue.trim();
	badge.firstChild.nodeValue = " . json_encode($this->version) . ";
	var update = document.getElementById('version');
	if (update) update.hidden = true;
});");
        return null;
    }
}
