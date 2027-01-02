<?php

namespace Database\Seeders;

/** Only for a new, sanitized catalog database with no sales or inventory. */
final class DemoFromCatalogSeeder extends DemoSeeder
{
    protected bool $useCatalog = true;
}
