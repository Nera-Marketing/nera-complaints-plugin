<?php
/**
 * Email template: complaint acknowledgement sent to the customer.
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
 *   string $order_ref      Customer order reference (may be empty).
 *   string $message        Customer's complaint message.
 *   string $edit_link      Admin edit link (not used in this template).
 *
 * @package Nera_Complaints
 */

defined( 'ABSPATH' ) || exit;

$has_adr = ( ! empty( $adr_name ) || ! empty( $adr_url ) || ! empty( $adr_email ) || ! empty( $adr_phone ) );
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html( $site_name ); ?> – <?php esc_html_e( 'Complaint Acknowledgement', 'nera-complaints' ); ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f4;font-family:Arial,Helvetica,sans-serif;color:#333333;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f4;padding:24px 0;">
	<tr>
		<td align="center">
			<table role="presentation" width="600" cellpadding="0" cellspacing="0"
				style="background-color:#ffffff;border-radius:6px;overflow:hidden;max-width:600px;width:100%;">

				<!-- Header -->
				<tr>
					<td style="background-color:#1a3a6b;padding:28px 32px;">
						<p style="margin:0;font-size:20px;font-weight:bold;color:#ffffff;">
							<?php echo esc_html( $site_name ); ?>
						</p>
					</td>
				</tr>

				<!-- Body -->
				<tr>
					<td style="padding:32px;">

						<h1 style="margin:0 0 16px;font-size:22px;color:#1a3a6b;">
							<?php esc_html_e( 'We have received your complaint', 'nera-complaints' ); ?>
						</h1>

						<?php if ( ! empty( $customer_name ) ) : ?>
						<p style="margin:0 0 16px;">
							<?php
							printf(
								/* translators: %s: customer name */
								esc_html__( 'Dear %s,', 'nera-complaints' ),
								esc_html( $customer_name )
							);
							?>
						</p>
						<?php endif; ?>

						<p style="margin:0 0 16px;">
							<?php esc_html_e( 'Thank you for getting in touch. We have received your complaint and it has been logged under the following reference:', 'nera-complaints' ); ?>
						</p>

						<!-- Reference box -->
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
							<tr>
								<td style="background-color:#f0f4ff;border-left:4px solid #1a3a6b;padding:14px 18px;border-radius:0 4px 4px 0;">
									<strong style="font-size:16px;color:#1a3a6b;"><?php echo esc_html( $reference ); ?></strong>
								</td>
							</tr>
						</table>

						<p style="margin:0 0 16px;">
							<?php
							printf(
								/* translators: %d: number of working days */
								esc_html(
									_n(
										'We will acknowledge your complaint within %d working day.',
										'We will acknowledge your complaint within %d working days.',
										$ack_days,
										'nera-complaints'
									)
								),
								(int) $ack_days
							);
							?>
						</p>

						<p style="margin:0 0 24px;">
							<?php
							printf(
								/* translators: %d: number of working days */
								esc_html(
									_n(
										'We aim to provide a full and final response within %d working day.',
										'We aim to provide a full and final response within %d working days.',
										$response_days,
										'nera-complaints'
									)
								),
								(int) $response_days
							);
							?>
						</p>

						<?php if ( ! empty( $message ) ) : ?>
						<!-- Complaint summary -->
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
							<tr>
								<td style="background-color:#fafafa;border:1px solid #e0e0e0;padding:14px 18px;border-radius:4px;">
									<p style="margin:0 0 6px;font-size:12px;color:#777777;text-transform:uppercase;letter-spacing:.05em;">
										<?php esc_html_e( 'Your complaint', 'nera-complaints' ); ?>
									</p>
									<p style="margin:0;line-height:1.6;">
										<?php echo nl2br( esc_html( $message ) ); ?>
									</p>
								</td>
							</tr>
						</table>
						<?php endif; ?>

						<!-- ADR block (only if at least one ADR detail is set) -->
						<?php if ( $has_adr ) : ?>
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
							<tr>
								<td style="border:1px solid #ffd080;background-color:#fffbf0;padding:16px 18px;border-radius:4px;">
									<p style="margin:0 0 8px;font-weight:bold;color:#996600;">
										<?php esc_html_e( 'Not satisfied with our response?', 'nera-complaints' ); ?>
									</p>
									<p style="margin:0 0 8px;">
										<?php esc_html_e( 'If you remain dissatisfied after receiving our final response, you may escalate your complaint to our independent dispute resolution provider:', 'nera-complaints' ); ?>
									</p>
									<ul style="margin:0;padding-left:20px;line-height:1.8;">
										<?php if ( ! empty( $adr_name ) ) : ?>
										<li><strong><?php echo esc_html( $adr_name ); ?></strong></li>
										<?php endif; ?>
										<?php if ( ! empty( $adr_url ) ) : ?>
										<li>
											<a href="<?php echo esc_url( $adr_url ); ?>" style="color:#1a3a6b;">
												<?php echo esc_html( $adr_url ); ?>
											</a>
										</li>
										<?php endif; ?>
										<?php if ( ! empty( $adr_email ) ) : ?>
										<li>
											<a href="mailto:<?php echo esc_attr( $adr_email ); ?>" style="color:#1a3a6b;">
												<?php echo esc_html( $adr_email ); ?>
											</a>
										</li>
										<?php endif; ?>
										<?php if ( ! empty( $adr_phone ) ) : ?>
										<li><?php echo esc_html( $adr_phone ); ?></li>
										<?php endif; ?>
									</ul>
								</td>
							</tr>
						</table>
						<?php endif; ?>

						<p style="margin:0;">
							<?php esc_html_e( 'Please keep your complaint reference safe — you will need it if you contact us about your complaint.', 'nera-complaints' ); ?>
						</p>

					</td>
				</tr>

				<!-- Footer -->
				<tr>
					<td style="background-color:#f4f4f4;padding:16px 32px;border-top:1px solid #e0e0e0;">
						<p style="margin:0;font-size:12px;color:#777777;">
							<?php
							printf(
								/* translators: %s: site name */
								esc_html__( 'This email was sent by %s.', 'nera-complaints' ),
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
