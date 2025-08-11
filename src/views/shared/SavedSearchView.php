<?php

namespace koinon\views\shared;

use koinon\Popup;

readonly class SavedSearchView
{
    /**
     * @param string $url_lang
     * @param string $file_url
     * @param array<string, array<string, string|int>> $request
     */
    public function __construct(private string $url_lang, private string $file_url, private array $request)
    {

    }
    /**
    * @param array<int, array<string, string|int>> $savedSearches
     */
    public function render(array $savedSearches): void
    {
        //edit search
        $confirm_editing_search = isset($this->request['sess']['edit_search_id']) ?
            '<form method="POST" class="d-flex gap-2 me-1" action="'.$this->url_lang.$this->file_url.'save-search">
                <input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'].'">
                <label type="text"  class="d-inline col-form-label" style="width:auto" name="name">'.vars('name').'</label>
                <input type="text"  class="d-inline form-control" style="width:auto" name="name" value="'.$_SESSION['edit_search_name'].'">
                <button class="btn btn-success p-2">'.vars('apply_changes').'</button>
                <a href="?cancel_editing=true" class="btn btn-danger p-2">'.vars('cancel').'</a>
                <div class="vr"></div>
            </form>' : "";
        //saved search
        //popup
        $content = '<form method="POST" class="text-center" action="'. $this->url_lang . $this->file_url . 'save-search" style="display:inline;">
                <input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'] .'">
                    <div class="container">
                        <div class="row mb-3">
                            <label for="searchName" class="col-md-3 col-form-label text-end">'. vars('name') .'</label>
                            <div class="col-md-7">
                                <input type="text" class="form-control" name="search_name" id="searchName" required>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">'. vars('save') .'</button>
                        </div>
                    </div>
                </form>';
        $confirmSavedSearch = new Popup('saveSearchModal', vars('save_search'), $content);


        echo '<div class="d-flex align-content-end flex-wrap justify-content-end">
                '.$confirm_editing_search.'
                <button class="btn btn-primary p-2 ms-1 me-5 dropdown-toggle text-center" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="dropdown-toogle-text">'.vars('saved_search').'</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-item d-flex justify-content-center align-items-center">
                    '.$confirmSavedSearch->triggerButton('saveSearchModal', vars("save_search"), 'w-100 dropdown-item btn btn-primary text-center').'
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    ';
        foreach ($savedSearches as $search) {
            echo '
                <li class="dropdown-item d-flex justify-content-between align-items-center">
                    <a href="?apply_search='.$search['id'].'" class="flex-grow-1 text-decoration-none">'.htmlspecialchars((string) $search['name']).'</a>
                    <a href="?edit_search='.$search['id'].'" class="ms-2 text-primary"><i class="glyphicon glyphicon-edit"></i></a>
                    <form method="POST" action="'.$this->url_lang.$this->file_url.'delete-search/'.$search['id'].'">
                        <input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'].'">
                        <a href="#" onclick="this.closest(\'form\').submit(); return false;" class="ms-2 text-danger"><i class="glyphicon glyphicon-trash"></i></a>
                    </form>
                </li>';
        }
        echo' </ul>
        </div>';
    }
}
