<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Event registrations</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 6px; }
        .meta { margin: 0 0 10px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 5px; text-align: left; vertical-align: top; }
        th { background: #f3f3f3; }
    </style>
</head>
<body>
    <h1>Event registrations</h1>
    <p class="meta">Generated at: {{ $generatedAt }}</p>
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Registered</th>
            <th>Event</th>
            <th>Member</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Member type</th>
            <th>Ticket type</th>
            <th>Registration type</th>
            <th>Fee</th>
            <th>Payment</th>
            <th>Status</th>
            <th>Ticket ID</th>
            <th>Ticket issued</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                <td>{{ $row['id'] }}</td>
                <td>{{ $row['registered'] }}</td>
                <td>{{ $row['event'] }}</td>
                <td>{{ $row['member'] }}</td>
                <td>{{ $row['email'] }}</td>
                <td>{{ $row['phone'] }}</td>
                <td>{{ $row['member_type'] }}</td>
                <td>{{ $row['ticket_type'] }}</td>
                <td>{{ $row['registration_type'] }}</td>
                <td>{{ $row['fee'] }}</td>
                <td>{{ $row['payment'] }}</td>
                <td>{{ $row['status'] }}</td>
                <td>{{ $row['ticket'] }}</td>
                <td>{{ $row['ticket_issued'] ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="14">No registrations.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
