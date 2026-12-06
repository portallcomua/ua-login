<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class UA_Login_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct( 'ua_login_widget', __( 'UA Login', 'ua-login' ), array( 'description' => __( 'Login button or user profile block.', 'ua-login' ) ) );
    }

    public function widget( $args, $instance ) {
        echo $args['before_widget'];
        if ( ! empty( $instance['title'] ) ) {
            echo $args['before_title'] . esc_html( $instance['title'] ) . $args['after_title'];
        }
        echo do_shortcode( '[ua_login display="button"]' );
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        $title = $instance['title'] ?? __( 'Account', 'ua-login' );
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'title' ) ) . '">' . esc_html__( 'Title:', 'ua-login' ) . '</label><input class="widefat" id="' . esc_attr( $this->get_field_id( 'title' ) ) . '" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" type="text" value="' . esc_attr( $title ) . '"></p>';
    }

    public function update( $new_instance, $old_instance ) {
        return array( 'title' => sanitize_text_field( $new_instance['title'] ?? '' ) );
    }
}
