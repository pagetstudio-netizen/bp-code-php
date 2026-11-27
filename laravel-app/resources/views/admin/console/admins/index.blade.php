@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading"><div><h2>Administrateurs</h2><p>Comptes internes et niveaux d’accès attribués.</p></div></header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vérifiez les informations saisies.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($canManageAdmins)
        <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Ajouter un administrateur</h4></div><div class="card-body">
            <div class="console-sensitive mb-1">Attribuez uniquement le niveau d’accès nécessaire au rôle.</div>
            <form method="POST" action="{{ route('admin.console.admins.store') }}" onsubmit="return confirm('Créer ce compte administrateur avec le niveau d’accès sélectionné ?')">@csrf
                <div class="form-row">
                    <div class="form-group col-md-3"><label class="console-form-label" for="admin-name">Nom</label><input id="admin-name" class="form-control" name="name" maxlength="150" required></div>
                    <div class="form-group col-md-3"><label class="console-form-label" for="admin-email">E-mail</label><input id="admin-email" class="form-control" type="email" name="email" autocomplete="email" required></div>
                    <div class="form-group col-md-3"><label class="console-form-label" for="admin-password">Mot de passe initial</label><input id="admin-password" class="form-control" type="password" name="password" autocomplete="new-password" required></div>
                    <div class="form-group col-md-3"><label class="console-form-label" for="admin-password-confirmation">Confirmer le mot de passe initial</label><input id="admin-password-confirmation" class="form-control" type="password" name="password_confirmation" autocomplete="new-password" required></div>
                    <div class="form-group col-md-3"><label class="console-form-label" for="admin-access">Niveau d’accès</label><select id="admin-access" class="form-control" name="access_level" required><option value="support">Support</option><option value="operations">Opérations</option><option value="super_admin">Administrateur principal</option></select></div>
                    <div class="form-group col-12"><label class="console-form-label" for="admin-reason">Motif de création</label><textarea id="admin-reason" class="form-control" name="reason" maxlength="1000" required></textarea></div>
                </div><button type="submit" class="btn btn-primary">Créer le compte</button>
            </form>
        </div></section>
    @else
        <div class="alert alert-info" role="status">Votre niveau d’accès ne permet pas de gérer les comptes administrateurs.</div>
    @endif
    <section class="card console-card"><div class="card-header"><h4 class="mb-0">Comptes administrateurs</h4></div><div class="card-body">
        @if($admins->count())
            <div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Nom</th><th>E-mail</th><th>Niveau d’accès</th><th>État</th>@if($canManageAdmins)<th>Action</th>@endif</tr></thead><tbody>
                @foreach($admins as $admin)<tr><td>{{ $admin->name }}</td><td>{{ $admin->email }}</td>
                    @if($canManageAdmins)<td><form id="admin-{{ $admin->id }}" method="POST" action="{{ route('admin.console.admins.update',$admin->id) }}" onsubmit="return confirm('Confirmer la modification des accès et de l’état de cet administrateur ?')">@csrf @method('PUT')
                        <label class="sr-only" for="admin-access-{{ $admin->id }}">Niveau d’accès de {{ $admin->name }}</label><select id="admin-access-{{ $admin->id }}" class="form-control mb-1" name="access_level" required><option value="support" @selected(($admin->access_level ?? '') === 'support')>Support</option><option value="operations" @selected(($admin->access_level ?? '') === 'operations')>Opérations</option><option value="super_admin" @selected(($admin->access_level ?? '') === 'super_admin')>Administrateur principal</option></select>
                        <label class="sr-only" for="admin-active-{{ $admin->id }}">État de {{ $admin->name }}</label><select id="admin-active-{{ $admin->id }}" class="form-control" name="is_active" required><option value="1" @selected((bool)($admin->is_active ?? true))>Actif</option><option value="0" @selected(!(bool)($admin->is_active ?? true))>Inactif</option></select>
                        <label class="sr-only" for="admin-reason-{{ $admin->id }}">Motif de modification</label><input id="admin-reason-{{ $admin->id }}" class="form-control mt-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required>
                    @else<td><span class="badge badge-light">{{ $admin->access_level ?? 'Non défini' }}</span>@endif
                    </td><td>{{ (bool)($admin->is_active ?? (($admin->status ?? 'active') === 'active')) ? 'Actif' : 'Inactif' }}</td>
                    @if($canManageAdmins)<td><button form="admin-{{ $admin->id }}" class="btn btn-sm btn-outline-primary" type="submit">Enregistrer l’accès</button></td></tr>@else</tr>@endif
                @endforeach
            </tbody></table></div>
        @else<div class="console-empty">Aucun compte administrateur à afficher.</div>@endif
    </div></section>
</div>
@endsection
