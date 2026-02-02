<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('sport.members') }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            padding: 20px 0;
            border-bottom: 2px solid #10b981;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18px;
            color: #10b981;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 11px;
            color: #666;
        }
        .filters {
            background: #f3f4f6;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .filters h3 {
            font-size: 11px;
            margin-bottom: 5px;
            color: #374151;
        }
        .filters span {
            display: inline-block;
            background: #e5e7eb;
            padding: 2px 8px;
            border-radius: 10px;
            margin: 2px;
            font-size: 9px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background: #10b981;
            color: white;
            padding: 8px 5px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
        }
        td {
            padding: 6px 5px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
        }
        tr:nth-child(even) {
            background: #f9fafb;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: bold;
        }
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 8px;
            color: #9ca3af;
        }
        .stats {
            margin-bottom: 15px;
            padding: 10px;
            background: #ecfdf5;
            border-radius: 4px;
        }
        .stats-item {
            display: inline-block;
            margin-right: 20px;
        }
        .stats-value {
            font-size: 16px;
            font-weight: bold;
            color: #10b981;
        }
        .stats-label {
            font-size: 9px;
            color: #6b7280;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('sport.members') }} - My Sport Book</h1>
        <p>{{ __('sport.exported_on') }} {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    @if(array_filter($filters))
    <div class="filters">
        <h3>{{ __('sport.applied_filters') }}:</h3>
        @if($filters['sport'])
            <span>{{ __('sport.sport') }}: {{ __('sport.' . $filters['sport']) }}</span>
        @endif
        @if($filters['is_licensed'] !== null && $filters['is_licensed'] !== '')
            <span>{{ __('sport.licensed') }}: {{ $filters['is_licensed'] === '1' ? __('sport.yes') : __('sport.no') }}</span>
        @endif
        @if($filters['is_active'] !== null && $filters['is_active'] !== '')
            <span>{{ __('sport.active') }}: {{ $filters['is_active'] === '1' ? __('sport.yes') : __('sport.no') }}</span>
        @endif
        @if($filters['level'])
            <span>{{ __('sport.level') }}: {{ __('sport.' . $filters['level']) }}</span>
        @endif
        @if($filters['gender'])
            <span>{{ __('sport.gender') }}: {{ __('sport.' . $filters['gender']) }}</span>
        @endif
    </div>
    @endif

    <div class="stats">
        <div class="stats-item">
            <div class="stats-value">{{ $members->count() }}</div>
            <div class="stats-label">{{ __('sport.total_members') }}</div>
        </div>
        <div class="stats-item">
            <div class="stats-value">{{ $members->where('is_licensed', true)->count() }}</div>
            <div class="stats-label">{{ __('sport.licensed_members') }}</div>
        </div>
        <div class="stats-item">
            <div class="stats-value">{{ $members->where('is_active', true)->count() }}</div>
            <div class="stats-label">{{ __('sport.active_members') }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 4%">#</th>
                @if(in_array('name', $columns))
                <th>{{ __('sport.name') }}</th>
                @endif
                @if(in_array('email', $columns))
                <th>{{ __('sport.email') }}</th>
                @endif
                @if(in_array('phone', $columns))
                <th>{{ __('sport.phone') }}</th>
                @endif
                @if(in_array('birth_date', $columns))
                <th>{{ __('sport.birth_date') }}</th>
                @endif
                @if(in_array('gender', $columns))
                <th>{{ __('sport.gender') }}</th>
                @endif
                @if(in_array('address', $columns))
                <th>{{ __('sport.address') }}</th>
                @endif
                @if(in_array('sport', $columns))
                <th>{{ __('sport.sport') }}</th>
                @endif
                @if(in_array('level', $columns))
                <th>{{ __('sport.level') }}</th>
                @endif
                @if(in_array('licensed', $columns))
                <th>{{ __('sport.licensed') }}</th>
                @endif
                @if(in_array('license_number', $columns))
                <th>{{ __('sport.license_number') }}</th>
                @endif
                @if(in_array('rating', $columns))
                <th>{{ __('sport.rating') }}</th>
                @endif
                @if(in_array('active', $columns))
                <th>{{ __('sport.active') }}</th>
                @endif
                @if(in_array('joined_at', $columns))
                <th>{{ __('sport.joined_at') }}</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($members as $index => $member)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                @if(in_array('name', $columns))
                <td>
                    <strong>{{ $member->last_name }}</strong> {{ $member->first_name }}
                </td>
                @endif
                @if(in_array('email', $columns))
                <td>{{ $member->email ?? '-' }}</td>
                @endif
                @if(in_array('phone', $columns))
                <td>{{ $member->phone ?? '-' }}</td>
                @endif
                @if(in_array('birth_date', $columns))
                <td>{{ $member->birth_date ? $member->birth_date->format('d/m/Y') : '-' }}</td>
                @endif
                @if(in_array('gender', $columns))
                <td>{{ $member->gender ? __('sport.' . $member->gender) : '-' }}</td>
                @endif
                @if(in_array('address', $columns))
                <td>{{ $member->address ?? '-' }}</td>
                @endif
                @if(in_array('sport', $columns))
                <td>
                    @if($member->sport === 'petanque')
                        <span class="badge badge-success">{{ __('sport.petanque') }}</span>
                    @elseif($member->sport === 'basketball')
                        <span class="badge badge-warning">{{ __('sport.basketball') }}</span>
                    @else
                        {{ $member->sport }}
                    @endif
                </td>
                @endif
                @if(in_array('level', $columns))
                <td>
                    @if($member->level)
                        {{ __('sport.' . $member->level) }}
                    @else
                        -
                    @endif
                </td>
                @endif
                @if(in_array('licensed', $columns))
                <td class="text-center">
                    @if($member->is_licensed)
                        <span class="badge badge-success">{{ __('sport.yes') }}</span>
                    @else
                        <span class="badge badge-danger">{{ __('sport.no') }}</span>
                    @endif
                </td>
                @endif
                @if(in_array('license_number', $columns))
                <td>{{ $member->license_number ?? '-' }}</td>
                @endif
                @if(in_array('rating', $columns))
                <td class="text-center">{{ $member->rating ?? 0 }}</td>
                @endif
                @if(in_array('active', $columns))
                <td class="text-center">
                    @if($member->is_active)
                        <span class="badge badge-success">{{ __('sport.yes') }}</span>
                    @else
                        <span class="badge badge-danger">{{ __('sport.no') }}</span>
                    @endif
                </td>
                @endif
                @if(in_array('joined_at', $columns))
                <td>{{ $member->joined_at ? $member->joined_at->format('d/m/Y') : '-' }}</td>
                @endif
            </tr>
            @empty
            <tr>
                <td colspan="{{ count($columns) + 1 }}" class="text-center" style="padding: 20px;">
                    {{ __('sport.no_members_found') }}
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>My Sport Book - {{ $user->name ?? '' }} - {{ now()->format('d/m/Y H:i') }}</p>
    </div>
</body>
</html>
