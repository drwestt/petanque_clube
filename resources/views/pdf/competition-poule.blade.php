<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ __('sport.poule') }} {{ $poule }} - {{ $competition->name }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 3px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
            color: #1a365d;
        }
        .header h2 {
            font-size: 18px;
            color: #2d3748;
        }
        .section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            background: #1a365d;
            color: white;
            padding: 8px 15px;
            margin-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #333;
            padding: 8px;
            text-align: center;
        }
        th {
            background: #e2e8f0;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        .team-name {
            text-align: left;
            font-weight: bold;
        }
        .rank {
            font-size: 16px;
            font-weight: bold;
        }
        .rank-1 { color: #d69e2e; }
        .rank-2 { color: #718096; }
        .rank-3 { color: #c05621; }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 10px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $competition->name }}</h1>
        <h2>{{ __('sport.poule') }} {{ $poule }}</h2>
    </div>

    <div class="section">
        <div class="section-title">{{ __('sport.ranking') }}</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>{{ __('sport.team') }}</th>
                    <th style="width: 50px;">{{ __('sport.wins') }}</th>
                    <th style="width: 50px;">{{ __('sport.losses') }}</th>
                    <th style="width: 60px;">{{ __('sport.points_for') }}</th>
                    <th style="width: 60px;">{{ __('sport.points_against') }}</th>
                    <th style="width: 50px;">+/-</th>
                </tr>
            </thead>
            <tbody>
                @foreach($teams as $index => $team)
                    <tr>
                        <td class="rank rank-{{ $index + 1 }}">{{ $index + 1 }}</td>
                        <td class="team-name">{{ $team->display_name }}</td>
                        <td>{{ $team->wins }}</td>
                        <td>{{ $team->losses }}</td>
                        <td>{{ $team->points_for }}</td>
                        <td>{{ $team->points_against }}</td>
                        <td>{{ $team->points_for - $team->points_against }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">{{ __('sport.matches') }}</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">{{ __('sport.partie') }}</th>
                    <th>{{ __('sport.team1') }}</th>
                    <th style="width: 80px;">{{ __('sport.score') }}</th>
                    <th>{{ __('sport.team2') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($matches as $match)
                    <tr>
                        <td>{{ $match->round }}</td>
                        <td class="team-name" style="text-align: center; {{ $match->winner_team_id === $match->team1_id ? 'font-weight: bold; color: #38a169;' : '' }}">
                            {{ $match->team1->display_name }}
                        </td>
                        <td>
                            @if($match->is_completed)
                                {{ $match->team1_score }} - {{ $match->team2_score }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="team-name" style="text-align: center; {{ $match->winner_team_id === $match->team2_id ? 'font-weight: bold; color: #38a169;' : '' }}">
                            {{ $match->team2->display_name }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        {{ config('app.name') }} - {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
