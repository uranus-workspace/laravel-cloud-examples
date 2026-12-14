from django.shortcuts import render

from links.models import Link


def index(request):
    return render(request, "links/index.html", {"links": Link.objects.all()[:50], "secure": request.is_secure()})
