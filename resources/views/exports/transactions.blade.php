<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Budget - {{ $clubName }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        .header p {
            color: #666;
        }
        .filters {
            background: #f5f5f5;
            padding: 10px 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .summary {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 15px;
        }
        .summary-box {
            flex: 1;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .summary-box.income {
            background: #d4edda;
            border: 1px solid #28a745;
        }
        .summary-box.expense {
            background: #f8d7da;
            border: 1px solid #dc3545;
        }
        .summary-box.balance {
            background: #e2e3e5;
            border: 1px solid #6c757d;
        }
        .summary-box h3 {
            font-size: 11px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-box .amount {
            font-size: 18px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background: #333;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        .income-row {
            color: #28a745;
        }
        .expense-row {
            color: #dc3545;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #666;
            font-size: 10px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .print-btn {
            position: fixed;
            top: 10px;
            right: 10px;
            background: #333;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .print-btn:hover {
            background: #555;
        }
        @media print {
            .print-btn, .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">🖨️ Imprimer</button>

    <div class="header">
        <h1>{{ $clubName }}</h1>
        <p>Rapport des mouvements financiers</p>
    </div>

    <div class="filters">
        <strong>Période :</strong>
        @if($from && $until)
            Du {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($until)->format('d/m/Y') }}
        @elseif($from)
            À partir du {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }}
        @elseif($until)
            Jusqu'au {{ \Carbon\Carbon::parse($until)->format('d/m/Y') }}
        @else
            Toutes les transactions
        @endif
        @if($type)
            | <strong>Type :</strong> {{ $type === 'income' ? 'Entrées uniquement' : 'Sorties uniquement' }}
        @endif
        | <strong>Généré le :</strong> {{ now()->format('d/m/Y à H:i') }}
    </div>

    <div class="summary">
        <div class="summary-box income">
            <h3>Total Entrées</h3>
            <div class="amount">{{ number_format($totalIncome, 2, ',', ' ') }} €</div>
        </div>
        <div class="summary-box expense">
            <h3>Total Sorties</h3>
            <div class="amount">{{ number_format($totalExpense, 2, ',', ' ') }} €</div>
        </div>
        <div class="summary-box balance">
            <h3>Solde</h3>
            <div class="amount">{{ number_format($balance, 2, ',', ' ') }} €</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 80px;">Date</th>
                <th style="width: 70px;">Type</th>
                <th style="width: 120px;">Catégorie</th>
                <th>Description</th>
                <th style="width: 100px;" class="text-right">Montant</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $transaction)
                <tr class="{{ $transaction->type === 'income' ? 'income-row' : 'expense-row' }}">
                    <td>{{ $transaction->date->format('d/m/Y') }}</td>
                    <td>{{ $transaction->type === 'income' ? '📈 Entrée' : '📉 Sortie' }}</td>
                    <td>{{ \App\Models\Transaction::categoriesByType($transaction->type)[$transaction->category] ?? $transaction->category }}</td>
                    <td>{{ $transaction->description }}</td>
                    <td class="text-right">
                        {{ $transaction->type === 'income' ? '+' : '-' }}{{ number_format($transaction->amount, 2, ',', ' ') }} €
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Aucune transaction trouvée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Document généré automatiquement par My Sport Book - {{ now()->format('d/m/Y H:i') }}</p>
    </div>
</body>
</html>
