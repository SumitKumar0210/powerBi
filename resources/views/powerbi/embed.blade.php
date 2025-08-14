<!DOCTYPE html>
<html>
<head>
    <title>Power BI Report</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.jsdelivr.net/npm/powerbi-client@2.21.0/dist/powerbi.min.js"></script>
</head>
<body style="margin:0;padding:0;">

    <div id="reportContainer" style="height: 100vh; width: 100%; overflow: hidden;"></div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var models = window['powerbi-client'].models;

            var embedConfiguration = {
                type: 'report',
                id: "{{ $reportId }}",
                embedUrl: "{{ $embedUrl }}",
                accessToken: "{{ $embedToken }}",
                tokenType: models.TokenType.Embed,
                settings: {
                    panes: {
                        filters: { visible: false },
                        pageNavigation: { visible: true }
                    },
                    background: models.BackgroundType.Transparent
                }
            };

            var reportContainer = document.getElementById('reportContainer');
            powerbi.embed(reportContainer, embedConfiguration);
        });
    </script>

</body>
</html>
