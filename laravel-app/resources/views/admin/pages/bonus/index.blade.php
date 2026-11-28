@extends('admin.partials.master')
@section('admin_content')
    <section id="dashboard-ecommerce">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">
                            <div class="d-flex justify-content-between">
                                <div>Bonus Lists</div>
                                <div><a href="{{route('admin.bonus.create')}}" class="btn btn-primary btn-sm"> <i class="bx bx-plus"></i> Add New Item </a> </div>
                            </div>
                        </h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body card-dashboard">
                            <div class="table-responsive">
                                <table class="table table-striped dataex-html5-selectors">
                                    <thead>
                                    <tr>
                                        <th>S.N</th>
                                        <th>Bonus name</th>
                                        <th>Counter</th>
                                        <th>Set service counter</th>
                                        <th>Code</th>
                                        <th>Expiration</th>
                                        <th>Status</th>
                                        <th>Active</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($datas as $key => $row)
                                        <tr>
                                            <td>{{$key + 1}}</td>
                                            <td>{{$row->bonus_name}}</td>
                                            <td>{{$row->counter}} Uses</td>
                                            <td>{{$row->set_service_counter}}</td>
                                            <td>{{$row->code}}</td>
                                            <td>
                                                @if($row->expires_at)
                                                    {{$row->expires_at->format('d/m/Y H:i')}}
                                                @elseif($row->expiry_duration_minutes)
                                                    After activation — {{intdiv($row->expiry_duration_minutes, 60)}} h {{$row->expiry_duration_minutes % 60}} min
                                                @else
                                                    No expiration (legacy code)
                                                @endif
                                            </td>
                                            <td>{{$row->status}}</td>
                                            <td>
                                                <form method="POST" action="{{route('admin.bonus.status', $row->id)}}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn @if($row->status == 'active') btn-success @else btn-danger @endif" style="padding: 3px 7px;font-size: 20px" title="Bonus status change">
                                                        <i class="bx @if($row->status == 'active') bx-up-arrow @else bx-down-arrow @endif"></i>
                                                    </button>
                                                </form>

                                                <a href="{{route('admin.bonus.create', $row->id)}}"
                                                   class="btn btn-warning" style="padding: 3px 7px;font-size: 20px" data-toggle="tooltip" title='Edit'>
                                                    <i class="bx bx-pencil"></i></a>
                                                <form method="POST" action="{{route('admin.bonus.delete', $row->id)}}"
                                                      class="d-inline">@csrf
                                                    {{method_field('DELETE')}}
                                                    <button type="submit"
                                                            style="padding: 3px 7px;"
                                                            class="btn btn-icon btn-danger delete_confirm{{$row->id}}"
                                                            data-toggle="tooltip" title='Delete'>
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                    @include('admin.partials.delete-confirmation')
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection


