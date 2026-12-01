from django.conf import settings
from django.core.management.base import BaseCommand, CommandError

from fiscal.tra_vfd import TraVfd, VfdError, run


class Command(BaseCommand):
    help = "Submit a prepared TRA VFD XML file on the server."

    def add_arguments(self, parser):
        parser.add_argument("operation", choices=("register", "receipt", "z-report"))
        parser.add_argument("payload")
        parser.add_argument("ack_file")

    def handle(self, *args, **options):
        client = TraVfd(settings.TRA_VFD)
        try:
            run(client, options["operation"], options["payload"], options["ack_file"])
        except (OSError, VfdError) as error:
            raise CommandError(str(error)) from error
        self.stdout.write(self.style.SUCCESS("TRA returned ACKCODE 0. Acknowledgment saved."))
