<td class="text-nowrap text-center">
    <button type="button" class="btn btn-sm btn-success btn-icon btn-wave js-open-user-detail" data-url="{{ route('users.show', $model) }}" title="{{ __('View') }}">
        <i class="ri-eye-line"></i>
    </button>

    @can('activity log view')
        <a href="{{ route('activity-logs.index', ['user_id' => $model->id]) }}" class="btn btn-sm btn-info btn-icon btn-wave" title="{{ __('Log aktivitas') }}">
            <i class="ri-history-line"></i>
        </a>
    @endcan

    @if (auth()->id() !== $model->id && $model->hasRole(\App\Support\Roles::PESERTA) && ! $model->hasRole(\App\Support\Roles::SUPER_ADMIN))
        <form action="{{ route('users.impersonate', $model) }}" method="post" class="d-inline">
            @csrf
            <button type="button" class="btn btn-sm btn-warning btn-icon btn-wave js-impersonate"
                data-name="{{ $model->name }}" title="{{ __('Masuk sebagai peserta ini') }}" aria-label="{{ __('Masuk sebagai :name', ['name' => $model->name]) }}">
                <i class="ri-spy-line"></i>
            </button>
        </form>
    @endif

    @can('user edit')
        <a href="{{ route('users.edit', $model) }}" class="btn btn-sm btn-primary btn-icon btn-wave" title="{{ __('Edit') }}">
            <i class="ri-pencil-line"></i>
        </a>
    @endcan

    @can('user delete')
        <form action="{{ route('users.destroy', $model) }}" method="post" class="d-inline">
            @csrf
            @method('delete')
            <button type="button" class="btn btn-sm btn-danger btn-icon btn-wave js-delete-confirm" title="{{ __('Delete') }}">
                <i class="ri-delete-bin-line"></i>
            </button>
        </form>
    @endcan
</td>
