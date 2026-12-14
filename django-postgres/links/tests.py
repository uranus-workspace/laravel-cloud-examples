from django.test import TestCase

from links.models import Link


class IndexTests(TestCase):
    def test_lists_links(self):
        Link.objects.create(url="https://example.com", title="Example")
        response = self.client.get("/", secure=True)
        self.assertContains(response, "Example")


class HealthTests(TestCase):
    def test_up_ignores_the_host_header(self):
        response = self.client.get("/up", HTTP_HOST="10.0.0.7:8080")
        self.assertEqual(response.status_code, 200)

    def test_ready_checks_the_database(self):
        response = self.client.get("/ready", HTTP_HOST="10.0.0.7:8080")
        self.assertEqual(response.json(), {"status": "ready"})
