<?php

class SDGView
{
    /**
     * @param string $url_lang
     * @param string $file_url
     * @param array<int, array<string, mixed>> $sdg_data
     * @param array<int, array<string, mixed>> $get_query
     * @param PolyForm $sdg_form
     */
    public function render(string $url_lang, string $file_url, array $sdg_data, array $get_query, PolyForm $sdg_form): void
    {
        echo '<h1>' . vars('Module Settings') . ' - ' . vars('SDG') . '</h1>';
        echo '<a href="' . $url_lang . 'Module-Management/study_modul_admin/Einstellungen/' . '" class="btn w-auto btn-secondary" role="button"> ' . vars('back') . '</a>';

        $sdg_form->initialize($url_lang . $file_url, 'sdg');
        $sdg_no_yes_options = [vars('No'), vars('Yes')];

        foreach ($sdg_data as $sdg) {
            $sdg_form->add((new Select(
                $sdg['sdg_' . $_SESSION['language']],
                $sdg_no_yes_options
            ))->setDefaultValue($get_query[$sdg['id']]['active_modul'])->setHelpText(vars('Select_Yes_No')));
        }

        $sdg_form->transact(vars('save'));
    }
}
