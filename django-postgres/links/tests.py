from django.test import TestCase

from links.models import Link


class IndexTests(TestCase):
    def test_lists_links(self):
        Link.objects.create(url="https://example.com", title="Example")
        response = self.client.get("/")
        self.assertContains(response, "Example")
