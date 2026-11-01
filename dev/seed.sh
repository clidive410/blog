#!/bin/sh
# Installs WordPress with the clidive theme and demo content: pages, the four menus the header
# uses (public, members, loggedin, loggedout, with sub-menus) and a home page slider.
# Run once, in the WP-CLI container:
#   docker compose -f dev/compose.yaml run --rm cli sh /opt/clidive/seed.sh
set -eu

if wp core is-installed 2>/dev/null; then
	echo "Already installed. Start over with: docker compose -f dev/compose.yaml down -v" >&2
	exit 1
fi

PASSWORD=${WP_ADMIN_PASSWORD:-$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')}
wp core install --url="$SITE_URL" --title=CLIDIVE --admin_user=admin \
	--admin_password="$PASSWORD" --admin_email=admin@example.test --skip-email
wp theme activate clidive
wp rewrite structure '/%postname%/'

# Two placeholder slider images for the home page. The header shows the club logo from the
# theme (images/clidive-logo.png, its default header image) because none is set here.
php -r '
foreach ([1 => [8, 52, 82], 2 => [32, 150, 180]] as $n => $rgb) {
	$im = imagecreatetruecolor(1200, 563);
	imagefill($im, 0, 0, imagecolorallocate($im, ...$rgb));
	imagestring($im, 5, 500, 274, "Slide $n (dev placeholder)", imagecolorallocate($im, 255, 255, 255));
	imagepng($im, "/tmp/slide-$n.png");
}
'
S1=$(wp media import /tmp/slide-1.png --porcelain)
S2=$(wp media import /tmp/slide-2.png --porcelain)

page() { # page <title> [parent id]
	wp post create --post_type=page --post_status=publish --post_title="$1" \
		--post_content="<p>$1: placeholder content for local testing.</p>" ${2:+--post_parent=$2} --porcelain
}
HOME_ID=$(wp post create --post_type=page --post_status=publish --post_title=Home --page_template=home.php --porcelain)
wp post meta add "$HOME_ID" dev_slides "$S1,$S2"
wp option update show_on_front page
wp option update page_on_front "$HOME_ID"

CLUB=$(page "About Clidive"); AIMS=$(page "Our Aims" "$CLUB"); SOCIAL=$(page "Social" "$CLUB")
JOIN=$(page "Membership")
DIVING=$(page "Diving"); BOATS=$(page "Our Boats" "$DIVING"); PROGRAMME=$(page "Dive Programme" "$DIVING")
TRAINING=$(page "Training"); TRY=$(page "Try Dive" "$TRAINING"); LEARN=$(page "Learn to Dive" "$TRAINING")
BLOG=$(page "Blog"); CONTACT=$(page "Contact"); MEMBERS=$(page "Members Pages")

item() { # item <menu> <page id> <title> [parent item id]
	wp menu item add-post "$1" "$2" --title="$3" ${4:+--parent-id=$4} --porcelain
}
for menu in public members; do
	wp menu create "$menu" >/dev/null
	M=$(item $menu "$CLUB" "OUR CLUB"); item $menu "$CLUB" "ABOUT CLIDIVE" "$M" >/dev/null
	item $menu "$AIMS" "OUR AIMS" "$M" >/dev/null; item $menu "$SOCIAL" "SOCIAL" "$M" >/dev/null
	if [ $menu = members ]; then
		item $menu "$MEMBERS" "MEMBERS' PAGES" >/dev/null
	else
		M=$(item $menu "$JOIN" "JOIN CLIDIVE"); item $menu "$JOIN" "MEMBERSHIP" "$M" >/dev/null
	fi
	M=$(item $menu "$DIVING" "DIVING"); item $menu "$DIVING" "OUR DIVING" "$M" >/dev/null
	item $menu "$BOATS" "OUR BOATS" "$M" >/dev/null; item $menu "$PROGRAMME" "DIVE PROGRAMME" "$M" >/dev/null
	M=$(item $menu "$TRAINING" "TRAINING"); item $menu "$TRY" "TRY DIVE" "$M" >/dev/null
	L=$(item $menu "$LEARN" "LEARN TO DIVE" "$M"); item $menu "$LEARN" "OCEAN DIVER (3rd level)" "$L" >/dev/null
	item $menu "$BLOG" "BLOG" >/dev/null; item $menu "$CONTACT" "CONTACT US" >/dev/null
done
wp menu create loggedout >/dev/null
wp menu item add-custom loggedout LOGIN "$SITE_URL/login/" >/dev/null
wp menu create loggedin >/dev/null
wp menu item add-custom loggedin LOGOUT "$SITE_URL/wp-login.php?action=logout" >/dev/null

echo
echo "Ready: $SITE_URL/ (signed out: public menu + LOGIN)."
echo "Sign in at $SITE_URL/wp-login.php as admin / $PASSWORD (members menu + LOGOUT)."
