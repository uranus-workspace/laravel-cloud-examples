from django.db import connection
from django.http import HttpResponse, JsonResponse


class HealthCheckMiddleware:
    """Answer health checks before Django validates the Host header."""

    def __init__(self, get_response):
        self.get_response = get_response

    def __call__(self, request):
        if request.path == "/up":
            return HttpResponse("OK")
        if request.path == "/ready":
            try:
                with connection.cursor() as cursor:
                    cursor.execute("select 1")
            except Exception:
                return JsonResponse({"status": "database unavailable"}, status=503)
            return JsonResponse({"status": "ready"})
        return self.get_response(request)
