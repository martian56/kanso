#!/usr/bin/env python3
import os
import sys
from pathlib import Path

from ufazien import UfazienAPIClient
from ufazien.utils import create_zip, find_website_config


def fail(message):
    print(f"Error: {message}")
    sys.exit(1)


def main():
    project_dir = Path(__file__).parent.absolute()
    print("Kanso deployment")
    print("=" * 50)

    if not (project_dir / ".env").is_file():
        fail(".env is missing, the app cannot start without it")

    client = UfazienAPIClient()

    if not client.access_token:
        email = os.getenv("UFAZIEN_HOSTING_EMAIL")
        password = os.getenv("UFAZIEN_HOSTING_PASSWORD")

        if not email or not password:
            fail("not logged in. Run `ufazien login` or set UFAZIEN_HOSTING_EMAIL and UFAZIEN_HOSTING_PASSWORD")

        try:
            client.login(email, password)
            print("Logged in to Ufazien")
        except Exception as e:
            fail(f"login failed: {e}")

    config = find_website_config(str(project_dir))

    if not config or not config.get("website_id"):
        fail(".ufazien.json with a website_id was not found")

    website_id = config["website_id"]
    domain = config.get("domain", "")
    print(f"Website: {config.get('website_name', 'Kanso')} ({website_id})")

    zip_path = create_zip(str(project_dir))
    print(f"Archive: {os.path.getsize(zip_path) / (1024 * 1024):.2f} MB")

    try:
        client.upload_zip(website_id, zip_path)
        print("Files uploaded")
    except Exception as e:
        fail(f"upload failed: {e}")
    finally:
        Path(zip_path).unlink(missing_ok=True)

    try:
        deployment = client.deploy_website(website_id)
        print(f"Deployment triggered, status: {deployment.get('status', 'queued')}")
    except Exception as e:
        fail(f"files were uploaded but the deployment was not triggered: {e}")

    if domain:
        print(f"Live at https://{domain}")


if __name__ == "__main__":
    main()
