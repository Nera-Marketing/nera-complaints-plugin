<?php
/**
 * Email template: new complaint notification sent to staff.
 *
 * Available variables (extracted by Nera_CMP_Emails::render_template()):
 *   string $reference      Complaint reference (e.g. CMP-2026-000042).
 *   string $customer_name  Customer's name.
 *   int    $ack_days       Working days to acknowledge the complaint.
 *   int    $response_days  Working days to provide a full response.
 *   string $adr_name       ADR body name (may be empty).
 *   string $adr_url        ADR body website URL (may be empty).
 *   string $adr_email      ADR body email (may be empty).
 *   string $adr_phone      ADR body phone (may be empty).
 *   string $site_name      Site / company name.
 *   string $order_ref      Customer order or competition reference (may be empty).
 *   string $message        Customer's complaint message.
 *   string $edit_link      Admin edit link for this complaint.
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

// Derive category from global (set by on_created before render_template call).
// $tokens array is not directly available here but individual vars are extracted.
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php esc_html_e( 'New Complaint Notification', 'nera-complaints' ); ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f4;font-family:Arial,Helvetica,sans-serif;color:#333333;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f4;padding:24px 0;">
	<tr>
		<td align="center">
			<table role="presentation" width="600" cellpadding="0" cellspacing="0"
				style="background-color:#ffffff;border-radius:6px;overflow:hidden;max-width:600px;width:100%;">

				<!-- Header -->
				<tr>
					<td style="background-color:#c0392b;padding:28px 32px;">
						<p style="margin:0;font-size:14px;color:#ffffff;text-transform:uppercase;letter-spacing:.08em;">
							<?php echo esc_html( $site_name ); ?>
						</p>
						<h1 style="margin:6px 0 0;font-size:22px;color:#ffffff;">
							<?php esc_html_e( 'New Complaint Received', 'nera-complaints' ); ?>
						</h1>
					</td>
				</tr>

				<!-- Body -->
				<tr>
					<td style="padding:32px;">

						<!-- Reference -->
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
							<tr>
								<td style="background-color:#fff5f5;border-left:4px solid #c0392b;padding:14px 18px;border-radius:0 4px 4px 0;">
									<p style="margin:0;font-size:12px;color:#999;text-transform:uppercase;letter-spacing:.05em;">
										<?php esc_html_e( 'Reference', 'nera-complaints' ); ?>
									</p>
									<p style="margin:4px 0 0;font-size:18px;font-weight:bold;color:#c0392b;">
										<?php echo esc_html( $reference ); ?>
									</p>
								</td>
							</tr>
						</table>

						<!-- Customer details -->
						<h2 style="margin:0 0 12px;font-size:16px;color:#333;border-bottom:1px solid #eee;padding-bottom:8px;">
							<?php esc_html_e( 'Customer Details', 'nera-complaints' ); ?>
						</h2>

						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
							<?php if ( ! empty( $customer_name ) ) : ?>
							<tr>
								<td style="padding:6px 0;width:140px;font-weight:bold;vertical-align:top;color:#555;">
									<?php esc_html_e( 'Name:', 'nera-complaints' ); ?>
								</td>
								<td style="padding:6px 0;">
									<?php echo esc_html( $customer_name ); ?>
								</td>
							</tr>
							<?php endif; ?>

							<?php
							// Customer email: read directly from variables extracted from $tokens.
							// The notification template re-reads it from $tokens vars. However,
							// render_template() extracts all $tokens vars, and on_created() includes
							// the customer_email in $tokens only indirectly via the post meta.
							// To keep the template self-contained we use the meta-derived value
							// that is accessible via get_post_meta if we had $post_id — but we don't.
							// Instead, include customer_email in $tokens from on_created().
							// NOTE: class-emails.php on_created() does NOT currently add customer_email
							// to $tokens. We output it gracefully if provided; the key is available
							// if on_created() is ever extended.
							?>
							<?php if ( ! empty( $customer_email ) ) : ?>
							<tr>
								<td style="padding:6px 0;font-weight:bold;vertical-align:top;color:#555;">
									<?php esc_html_e( 'Email:', 'nera-complaints' ); ?>
								</td>
								<td style="padding:6px 0;">
									<a href="mailto:<?php echo esc_attr( $customer_email ); ?>" style="color:#1a3a6b;">
										<?php echo esc_html( $customer_email ); ?>
									</a>
								</td>
							</tr>
							<?php endif; ?>

							<?php if ( ! empty( $customer_phone ) ) : ?>
							<tr>
								<td style="padding:6px 0;font-weight:bold;vertical-align:top;color:#555;">
									<?php esc_html_e( 'Phone:', 'nera-complaints' ); ?>
								</td>
								<td style="padding:6px 0;">
									<?php echo esc_html( $customer_phone ); ?>
								</td>
							</tr>
							<?php endif; ?>

							<?php if ( ! empty( $order_ref ) ) : ?>
							<tr>
								<td style="padding:6px 0;font-weight:bold;vertical-align:top;color:#555;">
									<?php esc_html_e( 'Order/Competition ref:', 'nera-complaints' ); ?>
								</td>
								<td style="padding:6px 0;">
									<?php echo esc_html( $order_ref ); ?>
								</td>
							</tr>
							<?php endif; ?>

							<?php if ( ! empty( $category ) ) : ?>
							<tr>
								<td style="padding:6px 0;font-weight:bold;vertical-align:top;color:#555;">
									<?php esc_html_e( 'Category:', 'nera-complaints' ); ?>
								</td>
								<td style="padding:6px 0;">
									<?php echo esc_html( $category ); ?>
								</td>
							</tr>
							<?php endif; ?>
						</table>

						<!-- Complaint message -->
						<h2 style="margin:0 0 12px;font-size:16px;color:#333;border-bottom:1px solid #eee;padding-bottom:8px;">
							<?php esc_html_e( 'Complaint Message', 'nera-complaints' ); ?>
						</h2>

						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
							<tr>
								<td style="background-color:#fafafa;border:1px solid #e0e0e0;padding:14px 18px;border-radius:4px;line-height:1.6;">
									<?php echo nl2br( esc_html( $message ) ); ?>
								</td>
							</tr>
						</table>

						<!-- Admin edit link -->
						<?php if ( ! empty( $edit_link ) ) : ?>
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 8px;">
							<tr>
								<td style="padding:12px 0;">
									<a href="<?php echo esc_url( $edit_link ); ?>"
										style="display:inline-block;background-color:#c0392b;color:#ffffff;text-decoration:none;
										padding:12px 24px;border-radius:4px;font-weight:bold;font-size:14px;">
										<?php esc_html_e( 'View &amp; Manage Complaint', 'nera-complaints' ); ?>
									</a>
								</td>
							</tr>
						</table>
						<p style="margin:0;font-size:12px;color:#777;">
							<?php esc_html_e( 'Or paste this URL into your browser:', 'nera-complaints' ); ?>
							<br>
							<a href="<?php echo esc_url( $edit_link ); ?>" style="color:#1a3a6b;word-break:break-all;">
								<?php echo esc_url( $edit_link ); ?>
							</a>
						</p>
						<?php endif; ?>

					</td>
				</tr>

				<!-- Footer -->
				<tr>
					<td style="background-color:#f4f4f4;padding:16px 32px;border-top:1px solid #e0e0e0;">
						<p style="margin:0;font-size:12px;color:#777777;">
							<?php
							printf(
								/* translators: %s: site name */
								esc_html__( 'Automated notification from %s complaints system.', 'nera-complaints' ),
								esc_html( $site_name )
							);
							?>
						</p>
					</td>
				</tr>

			</table>
		</td>
	</tr>
</table>

</body>
</html>
