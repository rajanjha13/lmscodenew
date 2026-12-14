<?php
defined('BASEPATH') OR exit('No direct script access allowed');
  
class Payment extends CI_Controller {
  
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library(array('form_validation','session'));
        $this->load->helper(array('url','html','form'));
             
     }
  
    public function index()
    {
        $this->load->view('razorpay');
    }   
    // Retired: this legacy browser callback accepted arbitrary payment fields.
    // All payments must use the signed /api/v1/checkout/razorpay-verify flow.
    public function razorPaySuccess()
    {
        $this->output
            ->set_status_header(410)
            ->set_content_type('application/json')
            ->set_output(json_encode(array(
                'status' => false,
                'code' => 'legacy_payment_endpoint_retired',
                'message' => 'Use the verified checkout endpoint.'
            )));
    }
    public function RazorThankYou()
    {
     $this->load->view('razorthankyou');
    }
}