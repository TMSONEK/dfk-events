<?php

namespace DFK\Events\Service;

/**
 * Zusatzfelder einer Veranstaltung: Definition aus der Metabox und Prüfung der Werte aus dem Formular.
 *
 * Ein Feld: key, label, type, scope ('attendee' = je Person, 'booking' = einmal je Buchung),
 * required, options (nur Auswahlfeld), hidden (gelöscht, aber Werte vorhanden).
 */
class ExtraFields {

	public const TYPES = array(
		'text'     => 'Text',
		'textarea' => 'Mehrzeiliger Text',
		'select'   => 'Auswahlfeld',
		'checkbox' => 'Checkbox',
		'date'     => 'Datum',
	);

	public const SCOPES = array(
		'attendee' => 'je Person',
		'booking'  => 'einmal je Buchung',
	);

	private const MAX_FIELDS = 20;

	/**
	 * Baut die Felddefinition aus den Zeilen der Metabox.
	 * Liegen schon Anmeldungen vor ($locked), bleiben Schlüssel, Typ und Geltung fest und
	 * gelöschte Felder werden nur ausgeblendet, damit vorhandene Werte lesbar bleiben.
	 *
	 * @param array $rows   Zeilen mit key, label, type, scope, required, options (Text, eine Option je Zeile), remove
	 * @param array $stored bisher gespeicherte Felder
	 * @return array{fields: array, errors: string[]}
	 */
	public static function fromRows( array $rows, array $stored, bool $locked ): array {
		$storedByKey = array_column( $stored, null, 'key' );
		$fields      = array();
		$errors      = array();
		$usedKeys    = array_keys( $storedByKey );

		foreach ( $rows as $number => $row ) {
			$label = trim( (string) ( $row['label'] ?? '' ) );
			$old   = $storedByKey[ $row['key'] ?? '' ] ?? null;
			$name  = 'Zusatzfeld ' . ( $number + 1 );

			if ( ! $old && ( '' === $label || ! empty( $row['remove'] ) ) ) {
				continue; // leere oder gleich wieder entfernte neue Zeile
			}
			if ( $old && ! empty( $row['remove'] ) && ! $locked ) {
				continue; // ohne Anmeldungen wird wirklich gelöscht
			}
			if ( '' === $label ) {
				$errors[] = "$name: Bitte eine Bezeichnung angeben.";
				continue;
			}

			$type  = (string) ( $row['type'] ?? '' );
			$scope = (string) ( $row['scope'] ?? '' );
			if ( $old && $locked ) {
				$type  = $old['type'];
				$scope = $old['scope'];
			}
			if ( ! isset( self::TYPES[ $type ] ) ) {
				$errors[] = "$name: Bitte einen Feldtyp wählen.";
				continue;
			}
			if ( ! isset( self::SCOPES[ $scope ] ) ) {
				$scope = 'attendee';
			}

			$options = array();
			if ( 'select' === $type ) {
				$options = array_values( array_unique( array_filter( array_map( 'trim', explode( "\n", (string) ( $row['options'] ?? '' ) ) ), 'strlen' ) ) );
				if ( ! $options ) {
					$errors[] = "„{$label}“: Ein Auswahlfeld braucht mindestens eine Option (eine je Zeile).";
				}
			}

			$key = $old['key'] ?? self::newKey( $label, $usedKeys );
			unset( $storedByKey[ $key ] );
			$usedKeys[] = $key;

			$fields[] = array(
				'key'      => $key,
				'label'    => mb_substr( $label, 0, 200 ),
				'type'     => $type,
				'scope'    => $scope,
				'required' => ! empty( $row['required'] ),
				'options'  => $options,
				'hidden'   => $old && $locked && ! empty( $row['remove'] ),
			);
		}

		// Mit Anmeldungen gehen auch Felder, die in der Eingabe fehlen, nicht verloren.
		if ( $locked ) {
			foreach ( $storedByKey as $old ) {
				$fields[] = array_merge( $old, array( 'hidden' => true ) );
			}
		}

		$visible = count( array_filter( $fields, fn( array $field ) => ! $field['hidden'] ) );
		if ( $visible > self::MAX_FIELDS ) {
			$errors[] = 'Höchstens ' . self::MAX_FIELDS . ' Zusatzfelder je Veranstaltung.';
		}
		return array(
			'fields' => $fields,
			'errors' => $errors,
		);
	}

	/**
	 * Hängt die sichtbaren Felder einer anderen Veranstaltung mit eigenen Schlüsseln an.
	 */
	public static function append( array $fields, array $source ): array {
		$usedKeys = array_column( $fields, 'key' );
		foreach ( $source as $field ) {
			if ( $field['hidden'] ) {
				continue;
			}
			$field['key'] = self::newKey( $field['label'], $usedKeys );
			$usedKeys[]   = $field['key'];
			$fields[]     = $field;
		}
		return $fields;
	}

	/**
	 * Prüft die Werte einer Person bzw. einer Buchung.
	 *
	 * @param array  $fields Felder einer Geltung (attendee oder booking)
	 * @param array  $raw    Schlüssel => eingegebener Wert
	 * @param string $who    für die Fehlermeldung, z. B. „Person 2“
	 * @return array{values: array, errors: string[]} nur ausgefüllte Werte
	 */
	public static function check( array $fields, array $raw, string $who ): array {
		$values = array();
		$errors = array();

		foreach ( $fields as $field ) {
			$value = trim( str_replace( "\r\n", "\n", (string) ( $raw[ $field['key'] ] ?? '' ) ) );
			if ( 'textarea' !== $field['type'] ) {
				$value = (string) preg_replace( '/\s+/u', ' ', $value );
			}
			if ( 'checkbox' === $field['type'] && '' !== $value ) {
				$value = '1';
			}
			$label = '„' . $field['label'] . '“';

			if ( '' === $value ) {
				if ( $field['required'] ) {
					$errors[] = 'checkbox' === $field['type'] ? "$who: Bitte $label bestätigen." : "$who: Bitte $label ausfüllen.";
				}
				continue;
			}
			if ( mb_strlen( $value ) > ( 'textarea' === $field['type'] ? 2000 : 200 ) ) {
				$errors[] = "$who: $label ist zu lang.";
			} elseif ( 'select' === $field['type'] && ! in_array( $value, $field['options'], true ) ) {
				$errors[] = "$who: Bitte bei $label eine der Möglichkeiten wählen.";
			} elseif ( 'date' === $field['type'] && ! self::isDate( $value ) ) {
				$errors[] = "$who: Bei $label bitte ein gültiges Datum angeben.";
			}
			$values[ $field['key'] ] = $value;
		}
		return array(
			'values' => $values,
			'errors' => $errors,
		);
	}

	/** Wert für die Anzeige: Checkbox als „Ja“, Datum deutsch. */
	public static function display( array $field, string $value ): string {
		if ( 'checkbox' === $field['type'] ) {
			return '' === $value ? '' : 'Ja';
		}
		if ( 'date' === $field['type'] && self::isDate( $value ) ) {
			return ( new \DateTimeImmutable( $value ) )->format( 'd.m.Y' );
		}
		return $value;
	}

	private static function isDate( string $value ): bool {
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		return $date && $date->format( 'Y-m-d' ) === $value;
	}

	/** Schlüssel aus der Bezeichnung, z. B. „Essenswunsch (vegan?)“ -> essenswunsch_vegan */
	private static function newKey( string $label, array $usedKeys ): string {
		$base = trim( (string) preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( $label ) ) ), '_' );
		$base = substr( $base, 0, 30 ) ?: 'feld';
		$key  = $base;
		for ( $number = 2; in_array( $key, $usedKeys, true ); $number++ ) {
			$key = $base . '_' . $number;
		}
		return $key;
	}
}
