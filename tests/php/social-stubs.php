<?php
/** WordPress stubs for SocialLoginTest (it runs in its own process). */
function sanitize_text_field( $v ) { return trim( (string) $v ); }
function sanitize_email( $v ) { return (string) $v; }
function is_email( $v ) { return false !== strpos( $v, '@' ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
function wp_salt() { return 'test-salt'; }
function get_users() { return $GLOBALS['social']['by_meta']; }
function get_user_by() { return $GLOBALS['social']['by_email']; }
function user_can() { return $GLOBALS['social']['staff']; }
function apply_filters( $hook, $value ) { return $value; }
function is_wp_error() { return false; }
function update_user_meta( $id ) { $GLOBALS['social']['linked'][] = $id; }
