<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ __('sport.partie') }} {{ $partie }} - {{ $competition->name }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 14px;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #333;
            padding-bottom: 15px;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
            color: #1a365d;
        }
        .header h2 {
            font-size: 22px;
            color: #2d3748;
            margin-bottom: 10px;
        }
        .header .info {
            font-size: 14px;
            color: #666;
        }
        .matches-grid {
            display: table;
            width: 100%;
            border-collapse: collapse;
        }
        .match-row {
            display: table-row;
        }
        .match-card {
            display: table-cell;
            width: 50%;
            padding: 10px;
            vertical-align: top;
        }
        .match-box {
            border: 2px solid #333;
            border-radius: 8px;
            padding: 15px;
            background: #f8f9fa;
        }
        .match-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 12px;
            color: #666;
        }
        .poule-badge {
            background: #3182ce;
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-weight: bold;
        }
        .terrain-badge {
            background: #38a169;
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
        }
        .teams {
            text-align: center;
        }
        .team {
            font-size: 18px;
            font-weight: bold;
            padding: 10px;
            margin: 5px 0;
            background: white;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .vs {
            font-size: 14px;
            color: #999;
            margin: 5px 0;
        }
        .score-box {
            margin-top: 15px;
            text-align: center;
        }
        .score-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .score-box td {
            border: 1px solid #333;
            padding: 8px;
            text-align: center;
            width: 50%;
            font-size: 20px;
            font-weight: bold;
            background: white;
        }
        .score-label {
            font-size: 10px;
            color: #666;
            margin-bottom: 5px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .no-matches {
            text-align: center;
            padding: 50px;
            color: #666;
            font-size: 18px;
        }
        table.matches-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table.matches-table th,
        table.matches-table td {
            border: 1px solid #333;
            padding: 12px 8px;
            text-align: center;
        }
        table.matches-table th {
            background: #1a365d;
            color: white;
            font-weight: bold;
        }
        table.matches-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        table.matches-table .team-name {
            font-weight: bold;
            font-size: 14px;
        }
        table.matches-table .score-cell {
            width: 80px;
            font-size: 18px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $competition->name }}</h1>
        <h2>{{ __('sport.partie') }} {{ $partie }}</h2>
        <div class="info">
            {{ $competition->date?->format('d/m/Y') }}
            @if($competition->location)
                - {{ $competition->location }}
            @endif
        </div>
    </div>

    @if($matches->isEmpty())
        <div class="no-matches">
            {{ __('sport.no_matches_yet') }}
        </div>
    @else
        <table class="matches-table">
            <thead>
                <tr>
                    <th style="width: 80px;">{{ __('sport.poule') }}</th>
                    <th style="width: 80px;">{{ __('sport.terrain') }}</th>
                    <th>{{ __('sport.team1') }}</th>
                    <th style="width: 60px;">{{ __('sport.score') }}</th>
                    <th>{{ __('sport.team2') }}</th>
                    <th style="width: 60px;">{{ __('sport.score') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($matches as $match)
                    <tr>
                        <td>
                            <span class="poule-badge" style="background: #3182ce; color: white; padding: 3px 8px; border-radius: 10px;">
                                {{ $match->poule_number ? __('sport.poule') . ' ' . $match->poule_number : '-' }}
                            </span>
                        </td>
                        <td>
                            @if($match->terrainModel)
                                <strong>{{ $match->terrainModel->number }}</strong>
                            @else
                                -
                            @endif
                        </td>
                        <td class="team-name">{{ $match->team1->display_name }}</td>
                        <td class="score-cell"></td>
                        <td class="team-name">{{ $match->team2->display_name }}</td>
                        <td class="score-cell"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        {{ config('app.name') }} - {{ __('sport.printed_on') }} {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
