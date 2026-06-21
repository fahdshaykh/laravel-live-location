<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf_token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Location Tracking</title>
    <style>
    #map {
        height: 400px;
        width: 100%;
    }
    header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 20px;
        background-color: #f8f9fa;
    }
    .info {
        position: absolute;
        top: 10px;
        right: 20px;
        background: #fff;
        padding: 5px 10px;
        border-radius: 6px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    </style>
</head>
<body>
    <header>
        <h1>Location Tracker</h1>
        <div class="info">
            <strong>Active</strong id="active-users"><span>0</span><br>
            <strong>You</strong id="your-location"><span>0</span><br>
            <strong>Status</strong id="status"><span>0</span><br>
        </div>
    </header>
    <div class="loading">
        <div class="spinner"></div>
        <div>Initializing map...</div>
    </div>
    <div id="map"></div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js" integrity="sha512-BwHfrr4c9kmRkLw6iXFdzcdWV/PGkVgiIyIWLLlTSXzWQzxuSg4DiQUCpauz/EWjgk5TYQqX/kvn9pG1NpYfqg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    {{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/socket.io/4.5.4/socket.io.js"></script> --}}
    <script>

        window.REVERB_KEY = '{{ env('REVERB_KEY') }}';
        window.REVERB_HOST = '{{ env('REVERB_HOST') }}';
        window.REVERB_PORT = '{{ env('REVERB_PORT') }}';
        window.REVERB_SCHEME = '{{ env('REVERB_SCHEME') }}';
        window.sessionId = '{{ session()->getId() }}';

    </script>

    @vite(['resources/js/app.js'])

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const map = L.map('map').setView([0, 0], 2);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            window.locationMap = map;

            const markers = {};

            const updateMarker = (userId, latitude, longitude) => {
                const isMe = userId === window.sessionId;
                if(!markers[userId]) {
                    markers[userId] = L.marker([latitude, longitude], {
                        icon: L.divIcon({
                            className: 'custom-div-icon',
                            html: `<div style="background-color:${isMe ? 'blue' : 'red'};width:20px;height:20px;border-radius:50%;border:2px solid #fff;"></div>`,
                            iconSize: [30, 30],
                            iconAnchor: [15, 15]
                        })
                    }).addTo(map);
                } else {
                    markers[userId].setLatLng([latitude, longitude]);

                }

                document.getElementById('active-users').querySelector('span').textContent = Object.keys(markers).length;
                if(isMe) {
                    document.getElementById('your-location').querySelector('span').textContent = `Lat: ${latitude.toFixed(4)}, Lng: ${longitude.toFixed(4)}`;
                }

            };

            const showError = (msg) => {
                const e = document.getElementById('error').querySelector('span');
                e.textContent = msg;
                e.classList.add('show');
                setTimeout(() => {
                    e.classList.remove('show');
                }, 3000);
            }

            const sendLocation = (latitude, longitude) => {
                fetch('/location', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf_token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ latitude, longitude })
                }).catch(err => {
                    showError('Failed to send location');
                });
            };

            if (navigator.geolocation) {
                navigator.geolocation.watchPosition((position) => {
                    const { latitude, longitude } = position.coords;
                    updateMarker(window.sessionId, latitude, longitude);
                    sendLocation(latitude, longitude);
                }, (error) => {
                    showError('Geolocation error: ' + error.message);
                }, {
                    enableHighAccuracy: true,
                    maximumAge: 10000,
                    timeout: 5000
                });
            } else {
                showError('Geolocation is not supported by this browser.');
            }

            if (window.Echo) {
                window.Echo.channel('location-tracking')
                    .listen('LocationUpdated', (e) => {
                        updateMarker(e.userId, e.latitude, e.longitude);
                    });
            } else {
                showError('Real-time updates not supported');
            }

            document.querySelector('.loading').style.display = 'none';
        });
    </script>
</body>
</html>