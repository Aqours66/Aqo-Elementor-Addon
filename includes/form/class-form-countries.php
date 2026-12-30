<?php
/**
 * Form countries
 *
 * The country list behind the "Country" and "Phone with country code" form fields:
 * ISO 3166-1 alpha-2 code, English name and international dialling code. The browser
 * shows the names in the visitor's language when it can (Intl.DisplayNames); the
 * server always stores the English name so emails and entries stay consistent.
 *
 * Flags are SVG files in assets/vendor/flags/ (country-flag-icons, MIT licence), not
 * emoji: Windows does not draw flag emoji, it shows two letters instead.
 *
 * @package Elementor_Addon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Imagint_Form_Countries {

	/** One country per line: ISO|Name|Dial code. */
	const DATA = <<<'LIST'
AF|Afghanistan|93
AL|Albania|355
DZ|Algeria|213
AS|American Samoa|1684
AD|Andorra|376
AO|Angola|244
AI|Anguilla|1264
AG|Antigua and Barbuda|1268
AR|Argentina|54
AM|Armenia|374
AW|Aruba|297
AU|Australia|61
AT|Austria|43
AZ|Azerbaijan|994
BS|Bahamas|1242
BH|Bahrain|973
BD|Bangladesh|880
BB|Barbados|1246
BY|Belarus|375
BE|Belgium|32
BZ|Belize|501
BJ|Benin|229
BM|Bermuda|1441
BT|Bhutan|975
BO|Bolivia|591
BA|Bosnia and Herzegovina|387
BW|Botswana|267
BR|Brazil|55
IO|British Indian Ocean Territory|246
VG|British Virgin Islands|1284
BN|Brunei|673
BG|Bulgaria|359
BF|Burkina Faso|226
BI|Burundi|257
KH|Cambodia|855
CM|Cameroon|237
CA|Canada|1
CV|Cape Verde|238
BQ|Caribbean Netherlands|599
KY|Cayman Islands|1345
CF|Central African Republic|236
TD|Chad|235
CL|Chile|56
CN|China|86
CO|Colombia|57
KM|Comoros|269
CG|Congo|242
CD|Congo (DR)|243
CK|Cook Islands|682
CR|Costa Rica|506
CI|Côte d'Ivoire|225
HR|Croatia|385
CU|Cuba|53
CW|Curaçao|599
CY|Cyprus|357
CZ|Czechia|420
DK|Denmark|45
DJ|Djibouti|253
DM|Dominica|1767
DO|Dominican Republic|1809
EC|Ecuador|593
EG|Egypt|20
SV|El Salvador|503
GQ|Equatorial Guinea|240
ER|Eritrea|291
EE|Estonia|372
SZ|Eswatini|268
ET|Ethiopia|251
FK|Falkland Islands|500
FO|Faroe Islands|298
FJ|Fiji|679
FI|Finland|358
FR|France|33
GF|French Guiana|594
PF|French Polynesia|689
GA|Gabon|241
GM|Gambia|220
GE|Georgia|995
DE|Germany|49
GH|Ghana|233
GI|Gibraltar|350
GR|Greece|30
GL|Greenland|299
GD|Grenada|1473
GP|Guadeloupe|590
GU|Guam|1671
GT|Guatemala|502
GG|Guernsey|44
GN|Guinea|224
GW|Guinea-Bissau|245
GY|Guyana|592
HT|Haiti|509
HN|Honduras|504
HK|Hong Kong|852
HU|Hungary|36
IS|Iceland|354
IN|India|91
ID|Indonesia|62
IR|Iran|98
IQ|Iraq|964
IE|Ireland|353
IM|Isle of Man|44
IL|Israel|972
IT|Italy|39
JM|Jamaica|1876
JP|Japan|81
JE|Jersey|44
JO|Jordan|962
KZ|Kazakhstan|7
KE|Kenya|254
KI|Kiribati|686
XK|Kosovo|383
KW|Kuwait|965
KG|Kyrgyzstan|996
LA|Laos|856
LV|Latvia|371
LB|Lebanon|961
LS|Lesotho|266
LR|Liberia|231
LY|Libya|218
LI|Liechtenstein|423
LT|Lithuania|370
LU|Luxembourg|352
MO|Macao|853
MG|Madagascar|261
MW|Malawi|265
MY|Malaysia|60
MV|Maldives|960
ML|Mali|223
MT|Malta|356
MH|Marshall Islands|692
MQ|Martinique|596
MR|Mauritania|222
MU|Mauritius|230
YT|Mayotte|262
MX|Mexico|52
FM|Micronesia|691
MD|Moldova|373
MC|Monaco|377
MN|Mongolia|976
ME|Montenegro|382
MS|Montserrat|1664
MA|Morocco|212
MZ|Mozambique|258
MM|Myanmar|95
NA|Namibia|264
NR|Nauru|674
NP|Nepal|977
NL|Netherlands|31
NC|New Caledonia|687
NZ|New Zealand|64
NI|Nicaragua|505
NE|Niger|227
NG|Nigeria|234
NU|Niue|683
NF|Norfolk Island|672
KP|North Korea|850
MK|North Macedonia|389
MP|Northern Mariana Islands|1670
NO|Norway|47
OM|Oman|968
PK|Pakistan|92
PW|Palau|680
PS|Palestine|970
PA|Panama|507
PG|Papua New Guinea|675
PY|Paraguay|595
PE|Peru|51
PH|Philippines|63
PL|Poland|48
PT|Portugal|351
PR|Puerto Rico|1787
QA|Qatar|974
RE|Réunion|262
RO|Romania|40
RU|Russia|7
RW|Rwanda|250
BL|Saint Barthélemy|590
SH|Saint Helena|290
KN|Saint Kitts and Nevis|1869
LC|Saint Lucia|1758
MF|Saint Martin|590
PM|Saint Pierre and Miquelon|508
VC|Saint Vincent and the Grenadines|1784
WS|Samoa|685
SM|San Marino|378
ST|São Tomé and Príncipe|239
SA|Saudi Arabia|966
SN|Senegal|221
RS|Serbia|381
SC|Seychelles|248
SL|Sierra Leone|232
SG|Singapore|65
SX|Sint Maarten|1721
SK|Slovakia|421
SI|Slovenia|386
SB|Solomon Islands|677
SO|Somalia|252
ZA|South Africa|27
KR|South Korea|82
SS|South Sudan|211
ES|Spain|34
LK|Sri Lanka|94
SD|Sudan|249
SR|Suriname|597
SE|Sweden|46
CH|Switzerland|41
SY|Syria|963
TW|Taiwan|886
TJ|Tajikistan|992
TZ|Tanzania|255
TH|Thailand|66
TL|Timor-Leste|670
TG|Togo|228
TK|Tokelau|690
TO|Tonga|676
TT|Trinidad and Tobago|1868
TN|Tunisia|216
TR|Türkiye|90
TM|Turkmenistan|993
TC|Turks and Caicos Islands|1649
TV|Tuvalu|688
VI|U.S. Virgin Islands|1340
UG|Uganda|256
UA|Ukraine|380
AE|United Arab Emirates|971
GB|United Kingdom|44
US|United States|1
UY|Uruguay|598
UZ|Uzbekistan|998
VU|Vanuatu|678
VA|Vatican City|379
VE|Venezuela|58
VN|Vietnam|84
WF|Wallis and Futuna|681
YE|Yemen|967
ZM|Zambia|260
ZW|Zimbabwe|263
LIST;

	/** Countries whose national numbers keep their leading 0 (it is part of the number). */
	const KEEP_ZERO = array( 'IT', 'SM', 'VA' );

	/** @var array|null ISO => array( 'name' => string, 'dial' => string ) */
	private static $all = null;

	/** @return array ISO => array( 'name' => string, 'dial' => string ), sorted by name. */
	public static function all() {
		if ( null === self::$all ) {
			self::$all = array();
			foreach ( preg_split( '/\r\n|\r|\n/', self::DATA ) as $line ) {
				$p = explode( '|', trim( $line ) );
				if ( 3 !== count( $p ) ) {
					continue;
				}
				self::$all[ $p[0] ] = array(
					'name' => $p[1],
					'dial' => $p[2],
				);
			}
		}
		return self::$all;
	}

	/** One country, or null when the code is not on the list. */
	public static function get( $iso ) {
		$iso = strtoupper( (string) $iso );
		$all = self::all();
		return isset( $all[ $iso ] ) ? $all[ $iso ] : null;
	}

	/** Names for a settings dropdown: ISO => "Name (+dial)". */
	public static function options() {
		$out = array();
		foreach ( self::all() as $iso => $c ) {
			$out[ $iso ] = $c['name'] . ' (+' . $c['dial'] . ')';
		}
		return $out;
	}

	/**
	 * Codes written in a settings box ("MY, SG; id") as a clean list of known ISO codes.
	 *
	 * @param string $text Codes separated by commas, semicolons, spaces or new lines.
	 * @return string[]
	 */
	public static function parse_codes( $text ) {
		$out = array();
		foreach ( preg_split( '/[\s,;]+/', strtoupper( (string) $text ) ) as $iso ) {
			if ( '' !== $iso && null !== self::get( $iso ) && ! in_array( $iso, $out, true ) ) {
				$out[] = $iso;
			}
		}
		return $out;
	}

	/** The country that goes with the site language (en_MY gives MY); United States when unknown. */
	public static function site_default() {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		if ( preg_match( '/^[a-z]{2,3}[_-]([A-Za-z]{2})\b/', (string) $locale, $m ) && null !== self::get( $m[1] ) ) {
			return strtoupper( $m[1] );
		}
		return 'US';
	}

	/** Public URL of a country's flag file. */
	public static function flag_url( $iso ) {
		return Assets_Loader::url( 'assets/vendor/flags/' . strtoupper( $iso ) . '.svg' );
	}

	/**
	 * What the browser needs to draw the picker: a list of [ISO, name, dial].
	 *
	 * @param string[] $only Show only these countries (empty = all).
	 */
	public static function for_script( array $only = array() ) {
		$out = array();
		foreach ( self::all() as $iso => $c ) {
			if ( $only && ! in_array( $iso, $only, true ) ) {
				continue;
			}
			$out[] = array( $iso, $c['name'], $c['dial'] );
		}
		return $out;
	}

	/**
	 * The phone number as it is stored and emailed: "+60 123456789".
	 *
	 * @param string $iso      Country code the visitor picked.
	 * @param string $national What the visitor typed after the country code.
	 * @return string Empty when the number is not plausible (4 to 14 digits, 15 with the country code).
	 */
	public static function format_phone( $iso, $national ) {
		$c = self::get( $iso );
		if ( ! $c ) {
			return '';
		}
		$typed  = ltrim( (string) $national );
		$digits = preg_replace( '/\D+/', '', $typed );
		// "+60 12 345 6789" typed into the number box: the country code is already known, drop it.
		if ( '+' === substr( $typed, 0, 1 ) ) {
			if ( 0 !== strpos( $digits, $c['dial'] ) ) {
				return ''; // A number for another country than the one picked.
			}
			$digits = substr( $digits, strlen( $c['dial'] ) );
		}
		if ( ! in_array( strtoupper( $iso ), self::KEEP_ZERO, true ) ) {
			$digits = ltrim( $digits, '0' );
		}
		$len = strlen( $digits );
		if ( $len < 4 || $len > 14 || strlen( $c['dial'] ) + $len > 15 ) {
			return '';
		}
		return '+' . $c['dial'] . ' ' . $digits;
	}
}
