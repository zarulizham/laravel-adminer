<?php

/**
 * Built-in plugin that hides the buttons the server-side guard
 * (Onecentlin\Adminer\DestructiveGuard) would refuse, so users don't run into
 * a 403. Hiding is only cosmetic: the guard in AdminerController is what
 * blocks the request.
 *
 * Registered by plugin-loader.php when adminer.disable_delete or
 * adminer.disable_destructive is on.
 */
class AdminerSafeMode
{
    /** @var bool */
    protected $disableDelete;

    /** @var bool */
    protected $disableDestructive;

    public function __construct($disableDelete, $disableDestructive)
    {
        $this->disableDelete = $disableDelete || $disableDestructive;
        $this->disableDestructive = (bool) $disableDestructive;
    }

    public function head()
    {
        $selectors = array();

        if ($this->disableDelete) {
            $selectors[] = 'input[name="delete"]';
            $selectors[] = 'input[name="truncate"]';
        }

        if ($this->disableDestructive) {
            $selectors[] = 'input[name="drop"]';
            $selectors[] = 'input[name="move"]';
            $selectors[] = 'input[name^="drop_col"]';
            $selectors[] = 'label:has(> input[name="overwrite"])';
        }

        if ($selectors) {
            echo '<style>' . implode(', ', $selectors) . " { display: none !important; }</style>\n";
        }

        return null;
    }
}
