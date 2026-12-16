@extends('layouts.app')

@section('title', __('Categories'))

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">{{ __('ASSET MANAGEMENT') }}</p>
            <h1>{{ __('Categories') }}</h1>
            <p class="page-subtitle">{{ __('Manage categories used by inventory items.') }}</p>
        </div>
        <a class="button button-primary" href="{{ route('categories.create') }}"><span>＋</span> {{ __('Add category') }}</a>
    </section>

    <section class="panel">
        @if ($categories->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">◈</div>
                <h3>{{ __('No categories yet') }}</h3>
                <p>{{ __('Create a category before adding inventory items.') }}</p>
                <a class="button button-primary" href="{{ route('categories.create') }}">{{ __('Add category') }}</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Category name') }}</th>
                            <th>{{ __('Items') }}</th>
                            <th class="actions-heading">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td><strong>{{ $category->name }}</strong></td>
                                <td>{{ number_format($category->items_count, 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</td>
                                <td class="row-actions">
                                    <a class="action-link" href="{{ route('categories.edit', $category) }}">{{ __('Edit') }}</a>
                                    @if ($category->items_count === 0)
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm(@js(__('Delete category :category?', ['category' => $category->name])))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="action-link action-danger" type="submit">{{ __('Delete') }}</button>
                                        </form>
                                    @else
                                        <span class="status-badge status-warning">{{ __('In use') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($categories->hasPages())
                <div class="pagination-wrap">{{ $categories->links() }}</div>
            @endif
        @endif
    </section>
@endsection
