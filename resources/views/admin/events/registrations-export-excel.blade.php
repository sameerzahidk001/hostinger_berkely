<html>
<head>
    <meta charset="utf-8">
    <title>Event registrations</title>
</head>
<body>
    <table border="1">
        <tr><th colspan="15">Event registrations</th></tr>
        <tr><td colspan="15">Generated at: {{ $generatedAt }}</td></tr>
        <tr>
            <th>ID</th>
            <th>Registration date time</th>
            <th>Event</th>
            <th>Member Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Member type</th>
            <th>Ticket type</th>
            <th>Registration type</th>
            <th>Fee</th>
            <th>Package</th>
            <th>Payment</th>
            <th>Status</th>
            <th>Ticket ID</th>
            <th>Ticket issued</th>
        </tr>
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
                <td>{{ $row['package'] }}</td>
                <td>{{ $row['payment'] }}</td>
                <td>{{ $row['status'] }}</td>
                <td>{{ $row['ticket'] }}</td>
                <td>{{ $row['ticket_issued'] ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="15">No registrations.</td></tr>
        @endforelse
    </table>
</body>
</html>
