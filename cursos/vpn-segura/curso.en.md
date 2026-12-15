---
titulo: Safe use of the corporate VPN
idioma: en
---

The VPN is the gateway to the organisation's network from outside the office. Anyone connected through it has, for all practical purposes, the same reach as if they were sitting at their own desk. This course explains how to use it without opening that door to anyone else.

**Duration:** about 40 minutes. **To pass:** 80 % correct answers in the final assessment. When you finish you will get a certificate and, if your access request requires it, you will be able to notify your completion from *My training*.

# What the VPN is and why it is so sensitive

A **virtual private network (VPN)** creates an encrypted tunnel between your computer and the organisation's internal network. Everything that travels through that tunnel is protected from anyone who may be listening on the network you are connected to: the wifi at a hotel, at home or at an airport.

Encryption protects **the path**, but it does not protect **the endpoints**. If your computer is compromised, the attacker travels through the tunnel with you. That is why the VPN is not just a technical tool: it is privileged access that comes with responsibilities.

## What the VPN gives you access to

- Shared folders, internal applications and servers that are not published on the Internet.
- Information that, because of its classification, must not leave the corporate network.
- Services that only accept connections from internal addresses.

## Why attackers go after it

VPN credentials are one of the most coveted targets. With them, an attacker does not need to break through any firewall: they walk in through the front door using your identity. Many of the most damaging *ransomware* attacks of recent years started with legitimate remote access used by the wrong person.

:::important Key idea
From the moment you connect to the VPN, your computer is part of the internal network. Anything that happens to your computer can affect the whole organisation.
:::

## Regulatory framework

The Spanish National Security Framework (ENS) requires remote access to be protected with strong authentication, its use to be logged and the people who use it to be trained. This course is part of that requirement: completing it is a precondition for being granted, or keeping, VPN access.

# Before connecting: the device and the place

Connection security starts before you click "Connect".

## Only use authorised devices

The corporate VPN must only be used from **devices provided or authorised by the organisation**. These devices have disk encryption enabled, managed antivirus or EDR, up-to-date patches and the security configuration applied.

A personal computer, even if it is yours and you look after it, does not offer those guarantees: it may have unmanaged software, unknown browser extensions or accounts shared with your family.

:::warning
Installing the corporate VPN client on a personal device, or copying its configuration to another device, is forbidden unless the IT department has given explicit, documented authorisation.
:::

## Check the state of your device

Before connecting, especially if you have not used the laptop for a few days:

1. **Install pending updates** and restart if asked to.
2. Check that the **antivirus or EDR** is active and shows no warnings.
3. If the device has been behaving strangely (sudden slowness, windows opening on their own, programs you do not recognise), **do not connect** and tell Support.

## Choose the network carefully

- **Preferred:** your home network, with the router password changed and the router updated, or the connection shared from your corporate mobile phone.
- **Acceptable with caution:** hotel or event networks, always with the VPN active from the very first moment.
- **Avoid:** open wifi networks with no password or with generic names ("Free_WiFi", "Airport_Free"). An attacker can create a network with that name and watch or tamper with the traffic before the tunnel is established.

## Mind your physical surroundings

The VPN encrypts data, but it does not stop someone from reading your screen over your shoulder. In public places:

- Sit with your back to a wall or use a **privacy filter**.
- Avoid calls or video calls where sensitive information is discussed.
- Never leave the laptop unattended, not even for a moment.

:::example Case study
Marta is working from a café. She connects to the café's wifi and opens the VPN. Next to her, someone sees a list of payslips on her screen. The tunnel was encrypted and yet the information was exposed. The VPN protects the network; you protect the screen.
:::

# Connecting securely

## Multi-factor authentication

VPN access always requires a **second factor**: a notification in the authenticator app on your phone, a one-time code or a physical key. This factor is the most effective defence against password theft.

:::important Never approve a request you did not start
If you receive an approval request (or a code) on your phone and **you were not trying to connect at that moment**, someone has your password. Reject the request and tell Security immediately. Attackers send repeated requests hoping that someone will press "Approve" out of fatigue or by mistake.
:::

## Make sure you connect to the right place

- Always use the **VPN client installed by the organisation** and the profile that comes configured.
- Do not follow links received by email or messaging apps to "download a new version of the VPN" or "revalidate your access". Client updates are distributed automatically or announced by IT through official channels.
- If the client shows a **certificate warning** or an unknown server, **do not accept it**: cancel the connection and report it. It is the typical sign that someone is getting in the middle.

## Your credentials are yours alone

- Do not share your username, password or second factor with anyone: not colleagues, not suppliers, not people who claim to be from Support. **IT staff will never ask you for your password or a verification code.**
- Do not store the password in notes, files or in the client itself if it offers to save it.
- If you suspect someone knows it, change it immediately and report it.

:::example Case study
On a Friday afternoon, Javier gets a call: "I'm from Support, we're migrating the VPN and I need the code you've just received on your phone so you don't lose access." The code arrives at that very moment. Javier hangs up, rejects the notification and calls Support on the usual number. An attacker was trying to log in with his password, obtained months earlier from a breach of another service.
:::

# While you are connected

## Work as if you were in the office

While the VPN is active, the same rules apply as at your desk: responsible browsing, no downloads from dubious sources and corporate tools for storing and sharing information.

## Do not modify the connection

- **Do not disable** the firewall, the antivirus or the security controls "to make it faster".
- **Do not install** other VPNs, proxies, anonymity extensions or remote control programs (such as TeamViewer or AnyDesk) that have not been provided by IT. They can create an alternative path into the internal network that nobody controls.
- **Do not share the laptop's connection** with other devices (wifi hotspot, Internet connection sharing).

## Be careful with your home network

At home, your corporate laptop shares the network with TVs, games consoles, phones and other devices that the organisation does not manage. To reduce the risk:

- Change the router's default password and keep its firmware up to date.
- If your router allows it, use a separate **guest network** for household devices.
- Do not plug other people's USB sticks, drives or phones into the laptop.

## Share your screen deliberately

In video calls with external people, share **only the window you need**, not the whole desktop. Close any documents, emails or internal applications that should not be seen beforehand.

## Disconnect when you finish

The VPN should not stay connected indefinitely. Disconnect it when you no longer need the internal network and **lock the computer** (Windows + L) whenever you get up, even for a minute. The VPN session closes automatically after a period of inactivity; do not try to get around it.

# What you must never do

This lesson sums up behaviours that are forbidden because of their risk. Breaking any of them can lead to remote access being withdrawn.

1. **Lending your access.** Not to a colleague who has forgotten their password, not to a family member, not to a supplier "just for a moment". Each access is personal and non-transferable, and it is logged in your name.
2. **Using unauthorised devices.** Not your home computer, not a tablet, not a customer's laptop.
3. **Approving MFA requests you were not expecting.** Reject them and report them.
4. **Bypassing the VPN.** No connecting from the internal network to the outside with your own tools, and no enabling remote access to your computer.
5. **Taking information out through unauthorised channels.** Do not copy information from the internal network to personal cloud services, personal email or USB sticks.
6. **Connecting with a device you suspect is infected.** If in doubt, do not connect and ask.
7. **Ignoring certificate or security warnings** from the VPN client.

:::note
All VPN connections are logged (user, time, origin and duration) in accordance with security regulations and the acceptable use policy you signed when you joined. These logs are used to detect unusual access and to protect your identity.
:::

# Incidents: what to do if something goes wrong

Detecting a problem in time greatly reduces its impact. **Reporting is never a mistake**, even if it turns out to be nothing.

## Report immediately if…

- You receive MFA requests or codes you did not ask for.
- Your laptop, or the phone with your second factor, is lost or stolen.
- You suspect someone knows your password.
- The VPN client shows certificate warnings or behaves differently from usual.
- You opened a suspicious attachment or link while connected.
- You see sign-ins on your account at times or places when you were not working.

## How to report

1. **Disconnect the VPN** if you suspect your device is compromised, but **do not switch it off** or delete anything: the information it holds may be needed for the investigation.
2. Contact **Support or Security** through the official channels (phone or incident portal). Do not use the affected device to send the report if you suspect it is infected.
3. Describe what happened, when, and what you were doing.

## Loss or theft

Report the loss of your laptop or phone **as soon as you notice**, also outside working hours. IT can block access, revoke the second factor and, where appropriate, wipe the device remotely. The sooner action is taken, the lower the risk.

:::tip Course summary
Authorised, up-to-date device · trusted network · MFA only when you asked for it · personal, non-transferable credentials · no shortcuts or unauthorised programs · disconnect and lock when you finish · report whenever in doubt.
:::

# Quiz

## Your personal laptop is more up to date than your corporate one. Can you install the VPN client on it to work from home?
- [ ] Yes, if it has antivirus and is up to date.
- [x] No, unless IT has given explicit, documented authorisation.
- [ ] Yes, as long as only you use it.
- [ ] Yes, if you delete the client afterwards.
> The VPN is only used from devices provided or authorised by the organisation, which have encryption, managed protection and a security configuration.

## You receive a VPN approval request on your phone and you were not trying to connect. What do you do?
- [ ] I approve it: it may be an automatic reconnection.
- [ ] I ignore it and carry on working.
- [x] I reject it and tell Security immediately.
- [ ] I approve it and then change my password.
> An unexpected request means someone has your password. You must reject it and report it.

## Someone claiming to be from Support asks you by phone for the code you have just received so that you "don't lose access during the migration". What do you do?
- [ ] I give it to them, because they are from Support.
- [ ] I give it to them, but change my password afterwards.
- [x] I do not give it, I hang up and contact Support through the official channel.
- [ ] I ask them to request it by email and then I send it.
> IT staff will never ask you for passwords or verification codes.

## What exactly does VPN encryption protect?
- [ ] The computer against viruses.
- [x] The data while it travels between your computer and the internal network.
- [ ] The screen against prying eyes.
- [ ] The passwords saved in the browser.
> The VPN protects the path. The device and the physical surroundings are still your responsibility.

## When connecting, the VPN client shows an invalid certificate or unknown server warning. What do you do?
- [ ] I accept the warning; it often happens in hotels.
- [x] I cancel the connection and report it to Support or Security.
- [ ] I temporarily disable the antivirus and try again.
- [ ] I connect to another wifi and accept the warning there.
> Certificate warnings are the typical sign that someone is getting in the middle of the connection.

## Which of these networks are preferred for connecting to the VPN? (Select all that apply)
- [x] The home network, with the router updated and its password changed.
- [x] The connection shared from the corporate mobile phone.
- [ ] An open wifi called "Free_WiFi" at an airport.
- [ ] Any network, because the VPN encrypts everything.
> Open networks allow attacks before the tunnel is established. Trusted networks are better.

## While connected to the VPN, a supplier asks you to install a remote control program to help you with an application. What do you do?
- [ ] I install it, because it is for work.
- [ ] I install it and uninstall it when we finish.
- [x] I do not install it; only the remote support tools provided by IT are used.
- [ ] I install it but disconnect the VPN first.
> Unauthorised remote control programs create a path into the internal network that nobody controls.

## A colleague has forgotten their password and urgently needs to access a folder. Can you connect with your VPN and hand them the laptop?
- [ ] Yes, if it is urgent.
- [ ] Yes, if you stay with them while they use it.
- [x] No. Access is personal and non-transferable; they must contact Support.
- [ ] Yes, if you record it afterwards in the incident log.
> Every access is logged in your name. Lending it is forbidden.

## You get up for a moment to get a coffee while connected at home. What should you do?
- [ ] Nothing, there is no risk at home.
- [x] Lock the computer (Windows + L).
- [ ] Turn off the screen.
- [ ] Close only the email.
> Locking the computer whenever you get up is a basic rule, at home too.

## You have lost the phone with your authenticator app. When should you report it?
- [ ] On Monday, when you are back at the office.
- [ ] When you need to connect again.
- [x] As soon as you notice, also outside working hours.
- [ ] Only if it had a weak unlock code.
> The sooner the second factor is revoked, the lower the risk.

## You suspect your laptop is infected while you are connected. What is the right thing to do? (Select all that apply)
- [x] Disconnect the VPN.
- [ ] Switch off the computer and delete the suspicious files.
- [x] Report it to Support or Security through an official channel.
- [ ] Run a cleaning tool downloaded from the Internet.
> Disconnect and report, but do not switch off or delete anything: it may be needed for the investigation.

## In a video call with a customer you need to show a presentation. What do you share?
- [ ] The whole desktop, it is quicker.
- [x] Only the presentation window, after closing anything that should not be seen.
- [ ] The desktop, but with the email minimised.
- [ ] Nothing; I send the presentation to their personal email.
> Sharing only the window you need avoids showing internal information by mistake.

## Can you copy a report from the internal network to your personal cloud to review it on your phone?
- [ ] Yes, if the cloud has a password.
- [ ] Yes, if you delete it afterwards.
- [x] No; internal information is only stored and shared with corporate tools.
- [ ] Yes, if the report contains no personal data.
> Taking information out through unauthorised channels is forbidden, even with good intentions.

## Why must you not share the corporate laptop's connection as a wifi hotspot?
- [ ] Because it uses a lot of battery.
- [x] Because other unmanaged devices could end up connected to a computer that is inside the internal network.
- [ ] Because the VPN stops encrypting.
- [ ] There is no problem in doing so.
> While the VPN is active, the laptop is part of the internal network.

## Which behaviours can lead to VPN access being withdrawn? (Select all that apply)
- [x] Lending your access to another person.
- [x] Disabling the antivirus so that the connection is faster.
- [ ] Disconnecting the VPN at the end of the working day.
- [x] Installing another VPN or an unauthorised proxy.
> Disconnecting when you finish is the right thing to do; the others are forbidden behaviours.

## Why is passing this course mandatory before getting VPN access?
- [ ] It is an administrative formality unrelated to security.
- [x] Because remote access is privileged access and security regulations require the people who use it to be trained.
- [ ] Because it makes the VPN faster.
- [ ] Because it replaces multi-factor authentication.
> The ENS requires training and awareness for those who access the systems, especially remotely.
