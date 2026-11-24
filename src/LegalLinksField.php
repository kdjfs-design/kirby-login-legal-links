<?php

namespace Kdjfs\LoginLegalLinks;

use Kirby\Form\Field\StructureField;

/**
 * Field type for the list of login links on Kirby 6. Identical to `structure`
 * except for the value of a field that was never saved.
 *
 * Kirby applies blueprint defaults only when a model is created, and the site
 * is never created – a `default` in the site blueprint would stay without
 * effect. The Panel starts from `reset()`, which sets the value to
 * `emptyValue()` (Form/Field/ValueField.php), and fills in what the content
 * file holds on top of that. Returning the default rows there shows the
 * presets until the field is saved; a list emptied on purpose is stored as an
 * empty value and stays empty.
 *
 * Kirby 5 does the same through `plugin/fields.php`, because it knows no field
 * classes for `structure`.
 */
final class LegalLinksField extends StructureField
{
    /**
     * Returns the preset rows instead of an empty list.
     *
     * @return array<int, array<string, mixed>> Rows of the `default` property
     */
    public function emptyValue(): array
    {
        return $this->default() ?? [];
    }
}
