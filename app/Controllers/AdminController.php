<?php
declare(strict_types=1);

final class AdminController
{
    public function __construct(private User $users, private Property $properties) {}

    public function dashboard(): void
    {
        require_admin();
        $stats = $this->properties->stats();
        $stats['users'] = $this->users->countAll();
        render('admin/dashboard', ['title' => __('admin.title'), 'stats' => $stats]);
    }

    public function listings(): void
    {
        require_admin();
        $filters = ['q' => mb_substr(trim(request_string($_GET, 'q')),0,100)];
        $page = max(1,min(10000,request_int($_GET, 'p', 1)));
        $properties = $this->properties->search($filters, $page, getCurrentLanguage(), null, true);
        $count = $this->properties->count($filters, getCurrentLanguage(), null, true);
        render('admin/listings', ['title' => __('admin.listings'), 'properties' => $properties, 'page' => $page, 'pageCount' => max(1,(int) ceil($count / 9))]);
    }

    public function setListingStatus(): void
    {
        $admin = require_admin();
        $id = request_int($_POST, 'id');
        $status = request_string($_POST, 'status');
        if ($id > 0 && in_array($status, ['published','rejected','archived'], true)) {
            $this->properties->setStatus($id, $status);
            $this->users->recordAdminAction((int) $admin['id'],'property.status','property',$id);
            flash('success', __('admin.publish_success'));
        } else {
            flash('error', __('form.required'));
        }
        redirect(page_url('admin-listings'));
    }

    public function users(): void
    {
        require_admin();
        $query = mb_substr(trim(request_string($_GET, 'q')),0,100);
        $page = max(1,min(10000,request_int($_GET, 'p', 1)));
        $count = $this->users->countSearch($query);
        render('admin/users', ['title' => __('admin.users'), 'users' => $this->users->all($page,$query), 'query' => $query, 'page' => $page, 'pageCount' => max(1,(int) ceil($count / 20))]);
    }

    public function setUserStatus(): void
    {
        $admin = require_admin();
        $id = request_int($_POST, 'id');
        $status = request_string($_POST, 'status');
        if ($id !== (int) $admin['id'] && in_array($status, ['active','suspended'], true)) {
            $this->users->setStatus($id,$status);
            $this->users->recordAdminAction((int) $admin['id'],'user.status','user',$id);
            flash('success', __('admin.user_status'));
        } else {
            flash('error', __('form.required'));
        }
        redirect(page_url('admin-users'));
    }
}
