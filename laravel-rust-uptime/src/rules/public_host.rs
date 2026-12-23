use std::net::IpAddr;

use laravel::validation::{Field, RuleError, ValidationRule};
use url::{Host, Url};

/// Refuses URLs that point at this machine or a private network.
///
/// The app requests whatever URL a visitor types, so without this anyone could
/// make it probe addresses only the server can reach. It looks at the URL as
/// written: a hostname that resolves to a private address still gets through.
pub struct PublicHost;

impl ValidationRule for PublicHost {
    async fn validate(&self, field: &Field<'_>) -> Result<(), RuleError> {
        let Some(value) = field.value.and_then(|value| value.as_str()) else {
            return Ok(());
        };

        let refused = match Url::parse(value)
            .ok()
            .and_then(|url| url.host().map(|host| host.to_owned()))
        {
            Some(Host::Domain(name)) => {
                name == "localhost" || name.ends_with(".localhost") || name.ends_with(".internal")
            }
            Some(Host::Ipv4(ip)) => !is_public(IpAddr::V4(ip)),
            Some(Host::Ipv6(ip)) => !is_public(IpAddr::V6(ip)),
            None => false,
        };

        if refused {
            return Err(field.reject("The :attribute must point at a public address."));
        }

        Ok(())
    }
}

fn is_public(ip: IpAddr) -> bool {
    match ip {
        IpAddr::V4(ip) => {
            !(ip.is_private()
                || ip.is_loopback()
                || ip.is_link_local()
                || ip.is_unspecified()
                || ip.is_broadcast()
                || is_shared(ip))
        }
        IpAddr::V6(ip) => {
            !(ip.is_loopback() || ip.is_unspecified() || ip.is_unique_local() || ip.is_unicast_link_local())
                && ip.to_ipv4_mapped().is_none_or(|v4| is_public(IpAddr::V4(v4)))
        }
    }
}

/// 100.64.0.0/10, the carrier-grade NAT range.
fn is_shared(ip: std::net::Ipv4Addr) -> bool {
    let [a, b, ..] = ip.octets();
    a == 100 && (b & 0b1100_0000) == 64
}
