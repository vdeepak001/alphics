<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Leads Export</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #18181b;
            margin: 16px;
        }
        .header {
            margin-bottom: 12px;
            border-bottom: 2px solid #10b981;
            padding-bottom: 8px;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            margin: 0 0 4px 0;
        }
        .meta {
            font-size: 9px;
            color: #52525b;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #d4d4d8;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #f4f4f5;
            font-size: 8.5px;
            text-transform: uppercase;
            color: #3f3f46;
        }
        tr:nth-child(even) td {
            background-color: #fafafa;
        }
        .muted {
            color: #71717a;
            font-size: 8.5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">Alphics Phonics — Leads Report</p>
        <p class="meta">
            Generated: {{ now()->format('d/m/Y h:i A') }}
            @if ($fromDate || $toDate)
                &bull; Date Range: {{ $fromDate ? \Illuminate\Support\Carbon::parse($fromDate)->format('d/m/Y') : 'Start' }} to {{ $toDate ? \Illuminate\Support\Carbon::parse($toDate)->format('d/m/Y') : 'End' }}
            @endif
            @if ($statusFilter)
                &bull; Status: {{ \App\Models\Lead::STATUSES[$statusFilter] ?? $statusFilter }}
            @endif
            @if ($teacherFilter)
                &bull; Teacher: {{ $teacherFilter }}
            @endif
            &bull; Total: {{ $leads->count() }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Lead #</th>
                <th>Date</th>
                <th>Student</th>
                <th>Phone</th>
                <th>Class &amp; School</th>
                <th>Contact Person</th>
                <th>Lead From</th>
                <th>Course</th>
                <th>Status</th>
                <th>Teacher / Sales</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($leads as $lead)
                <tr>
                    <td>{{ $lead->lead_number }}</td>
                    <td>{{ $lead->lead_date?->format('d/m/Y') ?: '—' }}</td>
                    <td>{{ $lead->student_name ?: '—' }}</td>
                    <td>{{ $lead->student_phone_no ?: '—' }}</td>
                    <td>
                        {{ $lead->student_class ?: '—' }}
                        @if ($lead->student_school)
                            <div class="muted">{{ $lead->student_school }}</div>
                        @endif
                    </td>
                    <td>{{ $lead->contact_person ?: '—' }}</td>
                    <td>{{ $lead->lead_from ?: '—' }}</td>
                    <td>
                        {{ $lead->course_interested ?: '—' }}
                        @if ($lead->category)
                            <div class="muted">{{ $lead->category }}</div>
                        @endif
                    </td>
                    <td>{{ \App\Models\Lead::STATUSES[$lead->status] ?? $lead->status }}</td>
                    <td>
                        @if ($lead->demo_teacher_name)
                            <div>Teacher: {{ $lead->demo_teacher_name }}</div>
                        @endif
                        @if ($lead->sales_person_name)
                            <div class="muted">Sales: {{ $lead->sales_person_name }}</div>
                        @endif
                        @if (! $lead->demo_teacher_name && ! $lead->sales_person_name)
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; color: #71717a;">No leads found for the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
